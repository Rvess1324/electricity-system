<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('registration screen includes team invitation context', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Laravel Team']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this->get(route('register', ['invitation' => $invitation->code]));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/register')
        ->where('teamInvitation.code', $invitation->code)
        ->where('teamInvitation.teamName', 'Laravel Team'),
    );
});

test('new users can register', function () {

    $response = $this->post(route('register.store'), [
        'first_name' => 'Test',
        'middle_name' => 'Middle',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'household',
        'phone_no' => '09123456789',
        'address' => '1 Test Street',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect();

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->first_name)->toBe('Test')
        ->and($user->middle_name)->toBe('Middle')
        ->and($user->last_name)->toBe('User')
        ->and($user->name)->toBe('Test Middle User');
});
