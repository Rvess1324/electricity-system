<?php

use App\Models\Admin;
use App\Models\EnergyTip;
use App\Models\Household;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function tipHousehold(array $applianceNames): User
{
    $user = User::factory()->create(['role' => 'household']);
    $household = Household::create(['user_id' => $user->id, 'address' => 'Tip Street']);

    foreach ($applianceNames as $name) {
        $household->appliances()->create([
            'appliance_name' => $name, 'wattage' => 100, 'quantity' => 1, 'hours_per_day' => 4, 'category' => 'Cooling',
        ]);
    }

    return $user;
}

function seedTips(): void
{
    $admin = Admin::create(['user_id' => User::factory()->create(['role' => 'admin'])->id]);

    foreach ([
        ['Set AC to 25°C', 'Each degree lower uses more power.', 'Cooling'],
        ['Clean the electric fan blades', 'Dust slows a fan down.', 'Cooling'],
        ['Keep the fridge door closed', 'Cold air escapes.', 'Kitchen'],
        ['Unplug idle devices', 'Standby power adds up, including TVs.', 'Other'],
    ] as [$title, $description, $category]) {
        $admin->energyTips()->create(compact('title', 'description', 'category'));
    }
}

function suggestedTitles($test, User $user): array
{
    $titles = [];

    $test->actingAs($user)->get('/household/tips')->assertInertia(function (Assert $page) use (&$titles) {
        $titles = collect($page->toArray()['props']['tips'])->where('suggested', true)->pluck('title')->all();
    });

    return $titles;
}

test('a fan and a refrigerator do not get air conditioner tips', function () {
    seedTips();

    $titles = suggestedTitles($this, tipHousehold(['Refrigerator', 'Electric fan']));

    expect($titles)->toContain('Clean the electric fan blades', 'Keep the fridge door closed')
        ->not->toContain('Set AC to 25°C')
        ->not->toContain('Unplug idle devices');
});

test('an air conditioner brings the air conditioner tips', function () {
    seedTips();

    expect(suggestedTitles($this, tipHousehold(['Split-type Aircon'])))->toBe(['Set AC to 25°C']);
});

test('a household without appliances gets no suggestions but still sees every tip', function () {
    seedTips();
    $user = tipHousehold([]);

    expect(suggestedTitles($this, $user))->toBe([]);

    $this->actingAs($user)->get('/household/tips')
        ->assertInertia(fn (Assert $page) => $page->has('tips', 4));
});

test('the category filter and saved tips still work', function () {
    seedTips();
    $user = tipHousehold(['Electric fan']);
    $tip = EnergyTip::where('category', 'Kitchen')->firstOrFail();

    $this->actingAs($user)->get('/household/tips?category=Kitchen')
        ->assertInertia(fn (Assert $page) => $page->has('tips', 1));

    $this->actingAs($user)->post("/household/tips/{$tip->id}/save")->assertRedirect();
    expect($user->household->savedTips()->count())->toBe(1);

    $this->actingAs($user)->delete("/household/tips/{$tip->id}/save")->assertRedirect();
    expect($user->household->savedTips()->count())->toBe(0);
});
