<?php

use App\Models\Electrician;
use App\Models\Household;
use App\Models\Meter;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function noticeHousehold(): array
{
    static $n = 0;
    $n++;

    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Notice Street']);
    $meter = Meter::create([
        'household_id' => $household->id,
        'meter_no' => 'NOTE-'.$n,
        'meter_type' => 'Single-phase',
        'installation_date' => '2024-01-01',
    ]);

    return [$user, $household, $meter];
}

function noticeElectrician(): array
{
    $user = User::factory()->create(['role' => 'electrician']);
    $electrician = Electrician::create([
        'user_id' => $user->id,
        'license_no' => 'NOTE-EL-'.$user->id,
        'status' => Electrician::APPROVED,
    ]);

    return [$user, $electrician];
}

function noticeJob(Household $household, Meter $meter, ?Electrician $electrician, string $status): ServiceRequest
{
    return ServiceRequest::create([
        'household_id' => $household->id,
        'meter_id' => $meter->id,
        'electrician_id' => $electrician?->id,
        'issue_description' => 'Lights keep flickering',
        'status' => $status,
        'requested_date' => now()->toDateString(),
    ]);
}

function noticeMessages(User $user): array
{
    return $user->notifications()->get()->map(fn ($n) => $n->data['message'])->all();
}

test('a new request notifies the administrators and nobody else', function () {
    [$householdUser, , $meter] = noticeHousehold();
    $adminA = User::factory()->create(['role' => 'admin']);
    $adminB = User::factory()->create(['role' => 'admin']);

    $this->actingAs($householdUser)->post('/household/requests', [
        'meter_id' => $meter->id,
        'issue_description' => 'Sparks near the meter box',
    ])->assertRedirect();

    expect($adminA->notifications()->count())->toBe(1)
        ->and($adminB->notifications()->count())->toBe(1)
        ->and($householdUser->notifications()->count())->toBe(0);
});

test('assigning tells the electrician and the household but not the admin', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$electricianUser, $electrician] = noticeElectrician();
    $admin = User::factory()->create(['role' => 'admin']);
    $job = noticeJob($household, $meter, null, 'pending');

    $this->actingAs($admin)->patch("/admin/requests/{$job->id}/assign", [
        'electrician_id' => $electrician->id,
    ])->assertRedirect();

    expect(noticeMessages($electricianUser))->toHaveCount(1)
        ->and(noticeMessages($electricianUser)[0])->toContain('New job assigned')
        ->and(noticeMessages($householdUser))->toHaveCount(1)
        ->and($admin->notifications()->count())->toBe(0);
});

test('each step of the job tells the household', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$electricianUser, $electrician] = noticeElectrician();
    $job = noticeJob($household, $meter, $electrician, 'assigned');

    $this->actingAs($electricianUser)->patch("/electrician/requests/{$job->id}/accept")->assertRedirect();
    $this->actingAs($electricianUser)->patch("/electrician/requests/{$job->id}/start")->assertRedirect();
    $this->actingAs($electricianUser)->patch("/electrician/requests/{$job->id}/resolve", [
        'completion_notes' => 'Replaced the breaker.',
    ])->assertRedirect();

    $messages = noticeMessages($householdUser);

    expect($messages)->toHaveCount(3)
        ->and(implode(' | ', $messages))->toContain('accepted')
        ->and(implode(' | ', $messages))->toContain('Work has started')
        ->and(implode(' | ', $messages))->toContain('rate the service')
        ->and($electricianUser->notifications()->count())->toBe(0);
});

test('a household cancelling tells the electrician but not itself', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$electricianUser, $electrician] = noticeElectrician();
    $job = noticeJob($household, $meter, $electrician, 'assigned');

    $this->actingAs($householdUser)->delete("/household/requests/{$job->id}")->assertRedirect();

    expect($electricianUser->notifications()->count())->toBe(1)
        ->and($householdUser->notifications()->count())->toBe(0);
});

test('an admin cancelling tells both the household and the electrician', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$electricianUser, $electrician] = noticeElectrician();
    $admin = User::factory()->create(['role' => 'admin']);
    $job = noticeJob($household, $meter, $electrician, 'assigned');

    $this->actingAs($admin)->patch("/admin/requests/{$job->id}/cancel")->assertRedirect();

    expect($householdUser->notifications()->count())->toBe(1)
        ->and($electricianUser->notifications()->count())->toBe(1);
});

test('a rating tells the electrician', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$electricianUser, $electrician] = noticeElectrician();
    $job = noticeJob($household, $meter, $electrician, 'resolved');

    $this->actingAs($householdUser)->post("/household/requests/{$job->id}/rating", ['rating' => 5])->assertRedirect();

    expect(noticeMessages($electricianUser)[0])->toContain('5/5');
});

test('the bell data and the notifications page show only my own notices', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$otherUser] = noticeHousehold();
    [, $electrician] = noticeElectrician();
    $admin = User::factory()->create(['role' => 'admin']);

    $first = noticeJob($household, $meter, null, 'pending');
    $second = noticeJob($household, $meter, null, 'pending');
    foreach ([$first, $second] as $job) {
        $this->actingAs($admin)->patch("/admin/requests/{$job->id}/assign", ['electrician_id' => $electrician->id]);
    }

    $this->actingAs($householdUser)->get('/household/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unread', 2)
            ->has('notifications.recent', 2));

    $this->actingAs($householdUser)->get('/notifications')
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications.data', 2));

    $this->actingAs($otherUser)->get('/notifications')
        ->assertInertia(fn (Assert $page) => $page->has('notifications.data', 0));
});

test('opening a notice marks it read and goes to its page', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [, $electrician] = noticeElectrician();
    $admin = User::factory()->create(['role' => 'admin']);
    $job = noticeJob($household, $meter, null, 'pending');

    $this->actingAs($admin)->patch("/admin/requests/{$job->id}/assign", ['electrician_id' => $electrician->id]);
    $notice = $householdUser->notifications()->firstOrFail();

    $this->actingAs($householdUser)->patch("/notifications/{$notice->id}/read")
        ->assertRedirect("/household/requests/{$job->id}");

    expect($notice->fresh()->read_at)->not->toBeNull();
});

test('nobody can open or read someone elses notice', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [$otherUser] = noticeHousehold();
    [, $electrician] = noticeElectrician();
    $admin = User::factory()->create(['role' => 'admin']);
    $job = noticeJob($household, $meter, null, 'pending');

    $this->actingAs($admin)->patch("/admin/requests/{$job->id}/assign", ['electrician_id' => $electrician->id]);
    $notice = $householdUser->notifications()->firstOrFail();

    $this->actingAs($otherUser)->patch("/notifications/{$notice->id}/read")->assertNotFound();

    expect($notice->fresh()->read_at)->toBeNull();
});

test('mark all as read clears the unread count', function () {
    [$householdUser, $household, $meter] = noticeHousehold();
    [, $electrician] = noticeElectrician();
    $admin = User::factory()->create(['role' => 'admin']);
    $job = noticeJob($household, $meter, null, 'pending');

    $this->actingAs($admin)->patch("/admin/requests/{$job->id}/assign", ['electrician_id' => $electrician->id]);

    expect($householdUser->unreadNotifications()->count())->toBe(1);

    $this->actingAs($householdUser)->post('/notifications/read-all')->assertRedirect();

    expect($householdUser->unreadNotifications()->count())->toBe(0);
});

test('guests cannot see notifications', function () {
    $this->get('/notifications')->assertRedirect();
});
