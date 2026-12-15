<?php

use App\Models\Electrician;
use App\Models\Household;
use App\Models\ServiceRating;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('the demo data covers every request status and every role', function () {
    config(['app.seed_demo' => true]);

    app(DatabaseSeeder::class)->run();

    $statuses = ServiceRequest::pluck('status')->unique()->sort()->values()->all();

    expect($statuses)->toBe(['accepted', 'assigned', 'cancelled', 'in_progress', 'pending', 'resolved']);
    expect(User::where('role', 'admin')->count())->toBe(1);
    expect(Household::count())->toBe(4);
    expect(Electrician::where('status', Electrician::APPROVED)->count())->toBe(3);
    expect(Electrician::where('status', Electrician::PENDING)->count())->toBe(1);
});

test('every demo request has a history and every household has usage', function () {
    config(['app.seed_demo' => true]);

    app(DatabaseSeeder::class)->run();

    foreach (ServiceRequest::with('events')->get() as $request) {
        expect($request->events->count())->toBeGreaterThan(0);
        expect($request->events->last()->status)->toBe($request->status);
    }

    foreach (Household::with('meters.usageRecords')->get() as $household) {
        expect($household->meters->flatMap->usageRecords->count())->toBeGreaterThan(0);
    }
});

test('the demo data includes sample ratings', function () {
    config(['app.seed_demo' => true]);

    app(DatabaseSeeder::class)->run();

    expect(ServiceRating::count())->toBe(2);
});

test('running the demo seeder twice does not duplicate anything', function () {
    config(['app.seed_demo' => true]);

    app(DatabaseSeeder::class)->run();
    $users = User::count();
    app(DatabaseSeeder::class)->run();

    expect(User::count())->toBe($users);
});
