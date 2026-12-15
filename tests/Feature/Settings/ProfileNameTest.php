<?php

use App\Models\User;

function updateProfile($test, User $user, array $data)
{
    return $test->actingAs($user)->patch(route('profile.update'), $data + ['email' => $user->email]);
}

test('first, middle and last name are saved and make up the full name', function () {
    $user = User::factory()->create();

    updateProfile($this, $user, ['first_name' => 'Juan', 'middle_name' => 'Dela', 'last_name' => 'Cruz'])
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->first_name)->toBe('Juan')
        ->and($user->middle_name)->toBe('Dela')
        ->and($user->last_name)->toBe('Cruz')
        ->and($user->name)->toBe('Juan Dela Cruz');
});

test('a blank middle name leaves no extra space in the full name', function () {
    $user = User::factory()->create();

    updateProfile($this, $user, ['first_name' => 'Maria', 'middle_name' => '', 'last_name' => 'Santos'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Maria Santos')
        ->and($user->fresh()->middle_name)->toBeNull();
});

test('each part can be changed on its own', function () {
    $user = User::factory()->create(['name' => 'Ana Reyes Lim']);

    updateProfile($this, $user, ['first_name' => 'Anna', 'middle_name' => 'Reyes', 'last_name' => 'Lim'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Anna Reyes Lim');

    updateProfile($this, $user, ['first_name' => 'Anna', 'middle_name' => 'Reyes', 'last_name' => 'Tan'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Anna Reyes Tan');
});

test('first and last name are required and the length is limited', function () {
    $user = User::factory()->create();

    updateProfile($this, $user, ['first_name' => '', 'last_name' => 'Cruz'])->assertSessionHasErrors('first_name');
    updateProfile($this, $user, ['first_name' => 'Juan', 'last_name' => ''])->assertSessionHasErrors('last_name');
    updateProfile($this, $user, ['first_name' => 'Juan', 'middle_name' => str_repeat('x', 101), 'last_name' => 'Cruz'])
        ->assertSessionHasErrors('middle_name');
});

test('a name set only as a full name is split into the parts', function () {
    $user = User::factory()->create(['name' => 'Pedro Luis Garcia']);

    expect($user->first_name)->toBe('Pedro')
        ->and($user->middle_name)->toBe('Luis')
        ->and($user->last_name)->toBe('Garcia');

    $single = User::factory()->create(['name' => 'Madonna']);

    expect($single->first_name)->toBe('Madonna')
        ->and($single->last_name)->toBeNull()
        ->and($single->name)->toBe('Madonna');
});

test('a user can only change their own profile', function () {
    $user = User::factory()->create(['name' => 'Own Name']);
    $other = User::factory()->create(['name' => 'Other Person']);

    updateProfile($this, $user, ['first_name' => 'Changed', 'last_name' => 'Name', 'id' => $other->id]);

    expect($other->fresh()->name)->toBe('Other Person');

    auth()->logout();
    $this->patch(route('profile.update'), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'x@example.com'])
        ->assertRedirect();
});
