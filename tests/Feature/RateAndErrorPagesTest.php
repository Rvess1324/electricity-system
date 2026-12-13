<?php

use App\Models\Household;
use App\Models\Meter;
use App\Models\User;
use App\Support\Rate;
use Inertia\Testing\AssertableInertia as Assert;

test('the rate falls back to the configured value until an admin changes it', function () {
    config(['electricity.rate' => 12]);

    expect(Rate::perKwh())->toBe(12.0);

    Rate::set(15.5);

    expect(Rate::perKwh())->toBe(15.5);
});

test('an admin can change the electricity rate', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/settings')
        ->assertInertia(fn (Assert $page) => $page->component('admin/settings')->has('rate'));

    $this->actingAs($admin)->put('/admin/settings', ['rate' => '14.25'])->assertRedirect();

    expect(Rate::perKwh())->toBe(14.25);
});

test('the rate must be a sensible number', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    foreach (['0', '-3', '101', 'abc', ''] as $bad) {
        $this->actingAs($admin)->put('/admin/settings', ['rate' => $bad])->assertSessionHasErrors('rate');
    }
});

test('only admins can open or change the settings', function () {
    $household = User::factory()->create(['role' => 'household']);
    $electrician = User::factory()->create(['role' => 'electrician']);

    foreach ([$household, $electrician] as $user) {
        $this->actingAs($user)->get('/admin/settings')->assertForbidden();
        $this->actingAs($user)->put('/admin/settings', ['rate' => '20'])->assertForbidden();
    }
});

test('guests are redirected away from the settings', function () {
    $this->get('/admin/settings')->assertRedirect();
    $this->put('/admin/settings', ['rate' => '20'])->assertRedirect();
});

test('new usage costs follow the rate the admin set', function () {
    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Rate Street']);
    $meter = Meter::create([
        'household_id' => $household->id,
        'meter_no' => 'RATE-M1',
        'meter_type' => 'Single-phase',
        'installation_date' => '2024-01-01',
    ]);
    Rate::set(20);

    $this->actingAs($user)->post("/household/meters/{$meter->id}/usage", [
        'usage_date' => now()->toDateString(),
        'kwh_used' => '10',
    ])->assertRedirect();

    expect((float) $meter->usageRecords()->firstOrFail()->estimated_cost)->toBe(200.0);
});

test('visitors get a friendly page instead of a bare error when debugging is off', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => false]);

    $this->get('/there-is-no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/error')
            ->where('status', 404));
});

test('a forbidden page also shows the friendly error page', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => false]);
    $household = User::factory()->create(['role' => 'household']);

    $this->actingAs($household)->get('/admin/dashboard')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/error')
            ->where('status', 403));
});
