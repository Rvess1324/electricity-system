<?php

use App\Models\Electrician;
use App\Models\Household;
use App\Models\Meter;
use App\Models\ServiceRating;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function ratingHousehold(): array
{
    static $n = 0;
    $n++;

    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Rating Street']);
    $meter = Meter::create([
        'household_id' => $household->id,
        'meter_no' => 'RATE-'.$n,
        'meter_type' => 'Single-phase',
        'installation_date' => '2024-01-01',
    ]);

    return [$user, $household, $meter];
}

function ratingElectrician(): array
{
    $user = User::factory()->create(['role' => 'electrician']);
    $electrician = Electrician::create([
        'user_id' => $user->id,
        'license_no' => 'RATE-EL-'.$user->id,
        'status' => Electrician::APPROVED,
    ]);

    return [$user, $electrician];
}

function ratingJob(Household $household, Meter $meter, ?Electrician $electrician, string $status = 'resolved'): ServiceRequest
{
    return ServiceRequest::create([
        'household_id' => $household->id,
        'meter_id' => $meter->id,
        'electrician_id' => $electrician?->id,
        'issue_description' => 'Outlet is not working',
        'status' => $status,
        'requested_date' => now()->toDateString(),
    ]);
}

test('a household rates a finished job once', function () {
    [$user, $household, $meter] = ratingHousehold();
    [, $electrician] = ratingElectrician();
    $job = ratingJob($household, $meter, $electrician);

    $this->actingAs($user)->post("/household/requests/{$job->id}/rating", [
        'rating' => 5,
        'comment' => 'Fast and polite.',
    ])->assertRedirect();

    $rating = ServiceRating::firstOrFail();

    expect($rating->rating)->toBe(5)
        ->and($rating->comment)->toBe('Fast and polite.')
        ->and($rating->electrician_id)->toBe($electrician->id)
        ->and($rating->household_id)->toBe($household->id);

    $this->actingAs($user)->post("/household/requests/{$job->id}/rating", ['rating' => 1])->assertStatus(422);

    expect(ServiceRating::count())->toBe(1);
});

test('jobs that are not finished cannot be rated', function () {
    [$user, $household, $meter] = ratingHousehold();
    [, $electrician] = ratingElectrician();

    foreach (['pending', 'assigned', 'accepted', 'in_progress', 'cancelled'] as $status) {
        $job = ratingJob($household, $meter, $electrician, $status);

        $this->actingAs($user)->post("/household/requests/{$job->id}/rating", ['rating' => 5])->assertForbidden();
    }

    expect(ServiceRating::count())->toBe(0);
});

test('another household cannot rate my job', function () {
    [, $household, $meter] = ratingHousehold();
    [$other] = ratingHousehold();
    [, $electrician] = ratingElectrician();
    $job = ratingJob($household, $meter, $electrician);

    $this->actingAs($other)->post("/household/requests/{$job->id}/rating", ['rating' => 5])->assertForbidden();

    expect(ServiceRating::count())->toBe(0);
});

test('the rating must be a whole number from one to five', function () {
    [$user, $household, $meter] = ratingHousehold();
    [, $electrician] = ratingElectrician();
    $job = ratingJob($household, $meter, $electrician);

    foreach ([0, 6, 'abc', 2.5, null] as $bad) {
        $this->actingAs($user)->post("/household/requests/{$job->id}/rating", ['rating' => $bad])
            ->assertSessionHasErrors('rating');
    }

    $this->actingAs($user)->post("/household/requests/{$job->id}/rating", [
        'rating' => 4,
        'comment' => str_repeat('x', 501),
    ])->assertSessionHasErrors('comment');

    expect(ServiceRating::count())->toBe(0);
});

test('the request page tells the household whether it can rate', function () {
    [$user, $household, $meter] = ratingHousehold();
    [, $electrician] = ratingElectrician();
    $job = ratingJob($household, $meter, $electrician);

    $this->actingAs($user)->get("/household/requests/{$job->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('request.can_rate', true)
            ->where('request.rating', null));

    ServiceRating::create([
        'service_request_id' => $job->id,
        'household_id' => $household->id,
        'electrician_id' => $electrician->id,
        'rating' => 3,
        'comment' => 'Okay',
    ]);

    $this->actingAs($user)->get("/household/requests/{$job->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('request.can_rate', false)
            ->where('request.rating.rating', 3));
});

test('the electrician sees the average and count on the dashboard', function () {
    [$userA, $electricianA] = ratingElectrician();
    [, $electricianB] = ratingElectrician();
    [, $household, $meter] = ratingHousehold();

    foreach ([5, 4] as $stars) {
        $job = ratingJob($household, $meter, $electricianA);
        ServiceRating::create([
            'service_request_id' => $job->id,
            'household_id' => $household->id,
            'electrician_id' => $electricianA->id,
            'rating' => $stars,
        ]);
    }

    $jobB = ratingJob($household, $meter, $electricianB);
    ServiceRating::create([
        'service_request_id' => $jobB->id,
        'household_id' => $household->id,
        'electrician_id' => $electricianB->id,
        'rating' => 1,
    ]);

    $this->actingAs($userA)->get('/electrician/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('rating.average', 4.5)
            ->where('rating.count', 2));
});

test('an electrician without ratings shows no average', function () {
    [$user] = ratingElectrician();

    $this->actingAs($user)->get('/electrician/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('rating.average', null)
            ->where('rating.count', 0));
});

test('the admin electrician list shows each electricians rating', function () {
    [, $electrician] = ratingElectrician();
    [, $household, $meter] = ratingHousehold();
    $job = ratingJob($household, $meter, $electrician);
    ServiceRating::create([
        'service_request_id' => $job->id,
        'household_id' => $household->id,
        'electrician_id' => $electrician->id,
        'rating' => 5,
    ]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/electricians')
        ->assertInertia(fn (Assert $page) => $page
            ->where('electricians.data.0.rating_avg', 5.0)
            ->where('electricians.data.0.rating_count', 1));
});

test('deleting the electrician keeps the rating but detaches it', function () {
    [, $electrician] = ratingElectrician();
    [, $household, $meter] = ratingHousehold();
    $job = ratingJob($household, $meter, $electrician);
    $rating = ServiceRating::create([
        'service_request_id' => $job->id,
        'household_id' => $household->id,
        'electrician_id' => $electrician->id,
        'rating' => 4,
    ]);

    $electrician->delete();

    expect($rating->fresh()->electrician_id)->toBeNull();
});
