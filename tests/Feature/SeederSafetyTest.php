<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('production does not create the well-known demo accounts', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.seed_demo' => false, 'app.admin_email' => null, 'app.admin_password' => null]);

    app(DatabaseSeeder::class)->run();

    expect(User::where('email', 'admin@example.com')->exists())->toBeFalse();
    expect(User::count())->toBe(0);
});

test('a server mistakenly set to local still does not get demo accounts', function () {
    app()->detectEnvironment(fn () => 'local');
    config(['app.seed_demo' => false, 'app.admin_email' => null, 'app.admin_password' => null]);

    app(DatabaseSeeder::class)->run();

    expect(User::where('email', 'admin@example.com')->exists())->toBeFalse();
});

test('production creates the real admin from configuration only', function () {
    app()->detectEnvironment(fn () => 'production');
    config([
        'app.seed_demo' => false,
        'app.admin_email' => 'owner@example.org',
        'app.admin_password' => 'a-long-unique-password',
    ]);

    app(DatabaseSeeder::class)->run();
    app(DatabaseSeeder::class)->run(); // running twice must not duplicate

    $admin = User::where('email', 'owner@example.org')->first();

    expect($admin)->not->toBeNull();
    expect($admin->role)->toBe('admin');
    expect(User::count())->toBe(1);
    expect(User::where('email', 'admin@example.com')->exists())->toBeFalse();
});

test('demo accounts are created when explicitly enabled', function () {
    app()->detectEnvironment(fn () => 'local');
    config(['app.seed_demo' => true]);

    app(DatabaseSeeder::class)->run();

    expect(User::where('email', 'admin@example.com')->exists())->toBeTrue();
});

test('the testing environment still gets the demo accounts', function () {
    app(DatabaseSeeder::class)->run();

    expect(User::where('email', 'admin@example.com')->exists())->toBeTrue();
});
