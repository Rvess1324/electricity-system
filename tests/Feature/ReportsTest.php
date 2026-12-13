<?php

use App\Models\Electrician;
use App\Models\Household;
use App\Models\Meter;
use App\Models\ServiceRating;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function reportData(): array
{
    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Report Street']);
    $meter = Meter::create([
        'household_id' => $household->id,
        'meter_no' => 'REP-1',
        'meter_type' => 'Single-phase',
        'installation_date' => '2024-01-01',
    ]);
    $electricianUser = User::factory()->create(['role' => 'electrician', 'name' => 'Report Electrician']);
    $electrician = Electrician::create([
        'user_id' => $electricianUser->id,
        'license_no' => 'REP-EL-1',
        'status' => Electrician::APPROVED,
    ]);

    $make = fn (string $status, array $extra = []) => ServiceRequest::create($extra + [
        'household_id' => $household->id,
        'meter_id' => $meter->id,
        'electrician_id' => $status === 'pending' ? null : $electrician->id,
        'issue_description' => 'Report test',
        'status' => $status,
        'requested_date' => now()->toDateString(),
    ]);

    $pending = $make('pending');
    $done = $make('resolved', ['requested_date' => now()->subDays(3)->toDateString(), 'resolved_date' => now()->toDateString()]);
    $other = $make('resolved', ['requested_date' => now()->subDays(1)->toDateString(), 'resolved_date' => now()->toDateString()]);

    foreach ([[$done, 5], [$other, 4]] as [$job, $stars]) {
        ServiceRating::create([
            'service_request_id' => $job->id,
            'household_id' => $household->id,
            'electrician_id' => $electrician->id,
            'rating' => $stars,
        ]);
    }

    return [$pending, $done, $other];
}

test('the reports show figures calculated from the real records', function () {
    reportData();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/reports')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports')
            ->where('totals.requests', 3)
            ->where('totals.open', 1)
            ->where('totals.households', 1)
            ->where('totals.avg_resolve_days', 2)
            ->where('ratings.count', 2)
            ->where('ratings.average', 4.5)
            ->has('by_status', 6)
            ->has('by_month', 6)
            ->where('electricians.0.name', 'Report Electrician')
            ->where('electricians.0.resolved', 2));
});

test('the requests are counted under the right status and month', function () {
    reportData();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/reports')
        ->assertInertia(fn (Assert $page) => $page
            ->where('by_status.0.status', 'pending')
            ->where('by_status.0.count', 1)
            ->where('by_status.4.status', 'resolved')
            ->where('by_status.4.count', 2)
            ->has('by_month.5.count'));
});

test('the reports work when there is nothing to report yet', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/reports')
        ->assertInertia(fn (Assert $page) => $page
            ->where('totals.requests', 0)
            ->where('totals.avg_resolve_days', null)
            ->where('ratings.average', null)
            ->where('ratings.count', 0)
            ->has('electricians', 0));
});

test('only admins can open the reports', function () {
    $household = User::factory()->create(['role' => 'household']);
    $electrician = User::factory()->create(['role' => 'electrician']);

    $this->actingAs($household)->get('/admin/reports')->assertForbidden();
    $this->actingAs($electrician)->get('/admin/reports')->assertForbidden();
});

test('guests are redirected away from the reports', function () {
    $this->get('/admin/reports')->assertRedirect();
});
