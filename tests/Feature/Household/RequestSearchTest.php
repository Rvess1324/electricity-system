<?php

use App\Models\Household;
use App\Models\Meter;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function searchHousehold(string $meterNo): array
{
    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Search Street']);
    $meter = Meter::create([
        'household_id' => $household->id, 'meter_no' => $meterNo,
        'meter_type' => 'Single-phase', 'installation_date' => '2024-01-01',
    ]);

    return [$user, $household, $meter];
}

function searchRequest(Household $household, Meter $meter, string $issue, string $status = 'pending'): ServiceRequest
{
    return ServiceRequest::create([
        'household_id' => $household->id, 'meter_id' => $meter->id, 'issue_description' => $issue,
        'status' => $status, 'requested_date' => now()->toDateString(),
    ]);
}

test('the household request search matches the issue and the meter number, case-insensitively', function () {
    [$user, $household, $meter] = searchHousehold('SRCH-100');
    searchRequest($household, $meter, 'Sparks near the breaker');
    searchRequest($household, $meter, 'Outlet is not working');

    $get = fn (string $url) => $this->actingAs($user)->get($url);

    $get('/household/requests?q=SPARKS')->assertInertia(fn (Assert $p) => $p->has('requests.data', 1)->where('filters.q', 'SPARKS'));
    $get('/household/requests?q=srch-100')->assertInertia(fn (Assert $p) => $p->has('requests.data', 2));
    $get('/household/requests?q=nothing-like-this')->assertInertia(fn (Assert $p) => $p->has('requests.data', 0));
    $get('/household/requests?q=')->assertInertia(fn (Assert $p) => $p->has('requests.data', 2));
});

test('search works together with the status filter', function () {
    [$user, $household, $meter] = searchHousehold('SRCH-200');
    searchRequest($household, $meter, 'Flickering light', 'pending');
    searchRequest($household, $meter, 'Flickering fan', 'resolved');

    $this->actingAs($user)->get('/household/requests?q=flickering&status=resolved')
        ->assertInertia(fn (Assert $p) => $p->has('requests.data', 1)->where('requests.data.0.issue_description', 'Flickering fan'));
});

test('search never shows another households requests', function () {
    [$user, $household, $meter] = searchHousehold('SRCH-300');
    [, $otherHousehold, $otherMeter] = searchHousehold('SRCH-301');
    searchRequest($household, $meter, 'My broken socket');
    searchRequest($otherHousehold, $otherMeter, 'Their broken socket');

    $this->actingAs($user)->get('/household/requests?q=broken')
        ->assertInertia(fn (Assert $p) => $p->has('requests.data', 1)->where('requests.data.0.issue_description', 'My broken socket'));
});

test('the search term survives pagination', function () {
    [$user, $household, $meter] = searchHousehold('SRCH-400');

    foreach (range(1, 12) as $i) {
        searchRequest($household, $meter, "Burnt plug {$i}");
    }

    $this->actingAs($user)->get('/household/requests?q=burnt')
        ->assertInertia(fn (Assert $p) => $p->has('requests.data', 10)->where('requests.next_page_url', fn ($url) => str_contains($url, 'q=burnt')));
});
