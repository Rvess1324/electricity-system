<?php

use App\Models\Electrician;
use App\Models\Household;
use App\Models\Meter;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function flowHousehold(): array
{
    static $n = 0;
    $n++;

    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Flow Street']);
    $meter = Meter::create([
        'household_id' => $household->id,
        'meter_no' => 'FLOW-'.$n,
        'meter_type' => 'Single-phase',
        'installation_date' => '2024-01-01',
    ]);

    return [$user, $household, $meter];
}

function flowElectrician(): array
{
    $user = User::factory()->create(['role' => 'electrician']);
    $electrician = Electrician::create([
        'user_id' => $user->id,
        'license_no' => 'FLOW-EL-'.$user->id,
        'status' => Electrician::APPROVED,
    ]);

    return [$user, $electrician];
}

function flowRequest(Household $household, Meter $meter, array $attributes = []): ServiceRequest
{
    return ServiceRequest::create($attributes + [
        'household_id' => $household->id,
        'meter_id' => $meter->id,
        'issue_description' => 'Breaker keeps tripping',
        'status' => 'pending',
        'requested_date' => now()->toDateString(),
    ]);
}

test('a submitted request starts as pending with a history entry', function () {
    [$user, , $meter] = flowHousehold();

    $this->actingAs($user)->post('/household/requests', [
        'meter_id' => $meter->id,
        'issue_description' => 'Sparks near the meter box',
    ])->assertRedirect();

    $request = ServiceRequest::first();

    expect($request->status)->toBe('pending');
    expect($request->events()->pluck('status')->all())->toBe(['pending']);
});

test('an admin assigns an electrician with an appointment', function () {
    [, $household, $meter] = flowHousehold();
    [, $electrician] = flowElectrician();
    $request = flowRequest($household, $meter);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch("/admin/requests/{$request->id}/assign", [
        'electrician_id' => $electrician->id,
        'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
    ])->assertRedirect();

    $request->refresh();

    expect($request->status)->toBe('assigned');
    expect($request->electrician_id)->toBe($electrician->id);
    expect($request->scheduled_at)->not->toBeNull();
    expect($request->events()->where('status', 'assigned')->count())->toBe(1);
});

test('an appointment in the past is rejected', function () {
    [, $household, $meter] = flowHousehold();
    [, $electrician] = flowElectrician();
    $request = flowRequest($household, $meter);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch("/admin/requests/{$request->id}/assign", [
        'electrician_id' => $electrician->id,
        'scheduled_at' => '2000-01-01T09:00',
    ])->assertSessionHasErrors('scheduled_at');

    expect($request->fresh()->status)->toBe('pending');
});

test('an assigned request can be reassigned but a finished one cannot', function () {
    [, $household, $meter] = flowHousehold();
    [, $first] = flowElectrician();
    [, $second] = flowElectrician();
    $admin = User::factory()->create(['role' => 'admin']);
    $request = flowRequest($household, $meter, ['electrician_id' => $first->id, 'status' => 'assigned']);

    $this->actingAs($admin)->patch("/admin/requests/{$request->id}/assign", ['electrician_id' => $second->id])
        ->assertRedirect();

    expect($request->fresh()->electrician_id)->toBe($second->id);

    $done = flowRequest($household, $meter, ['electrician_id' => $first->id, 'status' => 'resolved']);

    $this->actingAs($admin)->patch("/admin/requests/{$done->id}/assign", ['electrician_id' => $second->id])
        ->assertStatus(422);
});

test('an electrician works a job from accepted to completed with a report', function () {
    [, $household, $meter] = flowHousehold();
    [$user, $electrician] = flowElectrician();
    $request = flowRequest($household, $meter, ['electrician_id' => $electrician->id, 'status' => 'assigned']);

    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/accept")->assertRedirect();
    expect($request->fresh()->status)->toBe('accepted');

    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/start")->assertRedirect();
    expect($request->fresh()->status)->toBe('in_progress');

    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/resolve", [
        'completion_notes' => 'Replaced the faulty breaker.',
    ])->assertRedirect();

    $request->refresh();

    expect($request->status)->toBe('resolved');
    expect($request->completion_notes)->toBe('Replaced the faulty breaker.');
    expect($request->resolved_date)->not->toBeNull();
    expect($request->events()->pluck('status')->all())->toBe(['accepted', 'in_progress', 'resolved']);
});

test('steps cannot be skipped and a report is required', function () {
    [, $household, $meter] = flowHousehold();
    [$user, $electrician] = flowElectrician();
    $request = flowRequest($household, $meter, ['electrician_id' => $electrician->id, 'status' => 'assigned']);

    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/start")->assertStatus(422);
    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/resolve", [
        'completion_notes' => 'Trying to skip ahead',
    ])->assertStatus(422);

    expect($request->fresh()->status)->toBe('assigned');

    $request->update(['status' => 'in_progress']);

    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/resolve", ['completion_notes' => ''])
        ->assertSessionHasErrors('completion_notes');

    expect($request->fresh()->status)->toBe('in_progress');
});

test('an electrician cannot accept another electricians job', function () {
    [, $household, $meter] = flowHousehold();
    [$user] = flowElectrician();
    [, $other] = flowElectrician();
    $request = flowRequest($household, $meter, ['electrician_id' => $other->id, 'status' => 'assigned']);

    $this->actingAs($user)->patch("/electrician/requests/{$request->id}/accept")->assertForbidden();

    expect($request->fresh()->status)->toBe('assigned');
});

test('a household cancels a pending request and keeps its history', function () {
    [$user, $household, $meter] = flowHousehold();
    $request = flowRequest($household, $meter);

    $this->actingAs($user)->delete("/household/requests/{$request->id}")->assertRedirect();

    $request->refresh();

    expect($request->status)->toBe('cancelled');
    expect($request->events()->where('status', 'cancelled')->count())->toBe(1);
    expect(ServiceRequest::find($request->id))->not->toBeNull();
});

test('a household cannot cancel work that has already started', function () {
    [$user, $household, $meter] = flowHousehold();
    [, $electrician] = flowElectrician();
    $request = flowRequest($household, $meter, ['electrician_id' => $electrician->id, 'status' => 'in_progress']);

    $this->actingAs($user)->delete("/household/requests/{$request->id}")->assertForbidden();

    expect($request->fresh()->status)->toBe('in_progress');
});

test('an admin can cancel an open request but not a finished one', function () {
    [, $household, $meter] = flowHousehold();
    $admin = User::factory()->create(['role' => 'admin']);
    $open = flowRequest($household, $meter, ['status' => 'assigned']);
    $done = flowRequest($household, $meter, ['status' => 'resolved']);

    $this->actingAs($admin)->patch("/admin/requests/{$open->id}/cancel", ['reason' => 'Duplicate'])->assertRedirect();
    expect($open->fresh()->status)->toBe('cancelled');
    expect($open->fresh()->cancel_reason)->toBe('Duplicate');

    $this->actingAs($admin)->patch("/admin/requests/{$done->id}/cancel")->assertStatus(422);
    expect($done->fresh()->status)->toBe('resolved');
});

test('a household sees the progress of its own request only', function () {
    [$user, $household, $meter] = flowHousehold();
    [, $otherHousehold, $otherMeter] = flowHousehold();
    $mine = flowRequest($household, $meter);
    $theirs = flowRequest($otherHousehold, $otherMeter);

    $this->actingAs($user)->get("/household/requests/{$mine->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('household/requests/show')
            ->where('request.id', $mine->id));

    $this->actingAs($user)->get("/household/requests/{$theirs->id}")->assertForbidden();
});
