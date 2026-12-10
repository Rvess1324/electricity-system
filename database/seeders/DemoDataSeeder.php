<?php

namespace Database\Seeders;

use App\Actions\Teams\CreateTeam;
use App\Models\Admin;
use App\Models\Electrician;
use App\Models\Household;
use App\Models\Meter;
use App\Models\ServiceRating;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ServiceRequestNotifier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Extra, realistic-looking data for a classroom demo (all passwords: "password").
 * Only runs together with the demo accounts (SEED_DEMO_DATA=true) and only once.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Admin::first();

        if (! $admin || User::where('email', 'maria@example.com')->exists()) {
            return;
        }

        $rate = (float) config('electricity.rate');
        $adminUserId = $admin->user_id;

        $this->seedTips($admin);

        // --- electricians: two approved, one waiting for approval
        $ramon = $this->makeElectrician('Ramon Villanueva', 'ramon@example.com', [
            'license_no' => 'PRC-RME-0412', 'specialization' => 'Residential wiring',
            'qualification_type' => 'prc', 'years_experience' => 8,
        ]);
        $luz = $this->makeElectrician('Luz Mendoza', 'luz@example.com', [
            'license_no' => 'TESDA-NCII-2231', 'specialization' => 'Meter and breaker repair',
            'qualification_type' => 'tesda', 'years_experience' => 4,
        ]);
        $this->makeElectrician('Carlo Dizon', 'carlo@example.com', [
            'license_no' => 'TESDA-NCII-3008', 'specialization' => 'General electrical work',
            'qualification_type' => 'tesda', 'years_experience' => 2,
            'previous_work' => 'Assisted in house rewiring and lighting installation projects.',
            'status' => Electrician::PENDING,
        ]);

        // --- households with a meter, 30 days of usage, appliances and a plan
        [$mariaUser, $maria, $mariaMeter] = $this->seedHousehold(
            'Maria Santos', 'maria@example.com', 'Tetuan, Zamboanga City', '09170000001', 'MTR-2001', 11.0, $rate,
        );
        [$joseUser, $jose, $joseMeter] = $this->seedHousehold(
            'Jose Reyes', 'jose@example.com', 'Putik, Zamboanga City', '09170000002', 'MTR-2002', 7.0, $rate,
        );
        [$anaUser, $ana, $anaMeter] = $this->seedHousehold(
            'Ana Garcia', 'ana@example.com', 'Guiwan, Zamboanga City', '09170000003', 'MTR-2003', 15.0, $rate,
        );

        // --- service requests in every status, each with its history
        $this->makeRequest($maria, $mariaMeter, $mariaUser, $adminUserId, 'Breaker keeps tripping whenever the air conditioner runs.', 'in_progress', 2, $ramon);
        $this->makeRequest($maria, $mariaMeter, $mariaUser, $adminUserId, 'The kitchen outlet is warm to the touch.', 'pending', 0);
        $this->makeRequest($jose, $joseMeter, $joseUser, $adminUserId, 'Lights in the living room flicker at night.', 'assigned', 1, $luz);
        $joseDone = $this->makeRequest($jose, $joseMeter, $joseUser, $adminUserId, 'The meter box cover is broken.', 'resolved', 9, $ramon);
        $this->makeRequest($ana, $anaMeter, $anaUser, $adminUserId, 'There is a burning smell near a wall socket.', 'accepted', 1, $luz);
        $anaDone = $this->makeRequest($ana, $anaMeter, $anaUser, $adminUserId, 'No power in the bedroom outlets.', 'resolved', 15, $luz);
        $this->makeRequest($ana, $anaMeter, $anaUser, $adminUserId, 'Fixed by ourselves, request no longer needed.', 'cancelled', 6);

        foreach (ServiceRequest::with(['household.user', 'electrician.user'])->get() as $demoRequest) {
            if ($demoRequest->status === 'pending') {
                ServiceRequestNotifier::submitted($demoRequest);
            } else {
                ServiceRequestNotifier::statusChanged($demoRequest, $demoRequest->status);
            }
        }

        // Sample ratings (demo data only)
        $this->rate($joseDone, 5, 'Polite and fixed it quickly. (sample data)');
        $this->rate($anaDone, 4, 'Good work, arrived a little late. (sample data)');
    }

    private function rate(ServiceRequest $request, int $stars, string $comment): void
    {
        ServiceRating::create([
            'service_request_id' => $request->id,
            'household_id' => $request->household_id,
            'electrician_id' => $request->electrician_id,
            'rating' => $stars,
            'comment' => $comment,
        ]);
    }

    /**
     * @return array{0: User, 1: Household, 2: Meter}
     */
    private function seedHousehold(
        string $name,
        string $email,
        string $address,
        string $phone,
        string $meterNo,
        float $base,
        float $rate,
    ): array {
        $user = $this->makeUser($name, $email, 'household');
        $household = Household::create(['user_id' => $user->id, 'address' => $address, 'phone_no' => $phone]);
        $meter = $household->meters()->create([
            'meter_no' => $meterNo, 'meter_type' => 'Single-phase', 'installation_date' => '2024-03-01',
        ]);

        foreach (range(0, 29) as $i) {
            $kwh = round($base + 2.5 * sin($i / 3) + (($i * 7) % 5) / 10, 2);
            $meter->usageRecords()->create([
                'usage_date' => now()->subDays(29 - $i)->toDateString(),
                'kwh_used' => $kwh,
                'estimated_cost' => round($kwh * $rate, 2),
            ]);
        }

        $this->seedAppliancesAndPlan($household, $base);

        return [$user, $household, $meter];
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        app(CreateTeam::class)->handle($user, "{$user->name}'s Team", isPersonal: true);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function makeElectrician(string $name, string $email, array $profile): Electrician
    {
        $user = $this->makeUser($name, $email, 'electrician');

        return Electrician::create($profile + [
            'user_id' => $user->id,
            'phone_no' => '0918'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT),
            'address' => 'Zamboanga City',
            'service_area' => 'Zamboanga City',
            'status' => Electrician::APPROVED,
        ]);
    }

    private function seedTips(Admin $admin): void
    {
        $tips = [
            ['Use LED bulbs', 'LED bulbs use far less power than old bulbs and last much longer.', 'Lighting'],
            ['Turn off lights in empty rooms', 'A habit of switching off unused lights lowers your monthly kWh.', 'Lighting'],
            ['Clean the air conditioner filter', 'A clogged filter makes the unit work harder and use more electricity.', 'Cooling'],
            ['Use a fan with the air conditioner', 'A fan spreads cool air so you can set a higher temperature.', 'Cooling'],
            ['Keep the refrigerator door closed', 'Every opening lets cold air out and makes the compressor run longer.', 'Kitchen'],
            ['Do not put hot food in the fridge', 'Let food cool first so the refrigerator does not overwork.', 'Kitchen'],
            ['Switch off the TV at the socket', 'Televisions on standby still consume power.', 'Entertainment'],
            ['Wash full loads only', 'A full load uses less electricity per piece of laundry than two half loads.', 'Laundry'],
        ];

        foreach ($tips as [$title, $description, $category]) {
            $admin->energyTips()->create(['title' => $title, 'description' => $description, 'category' => $category]);
        }
    }

    private function seedAppliancesAndPlan(Household $household, float $base): void
    {
        $catalog = [
            ['Refrigerator', 150, 1, 24, 'Kitchen', 'high', 24],
            ['Air conditioner', 900, 1, 6, 'Cooling', 'medium', 4],
            ['LED lights', 10, 8, 6, 'Lighting', 'low', 5],
        ];

        $plan = $household->energyPlans()->create([
            'plan_name' => 'Monthly Saving Plan',
            'monthly_kwh_target' => round($base * 30 * 0.9),
            'monthly_budget' => round($base * 30 * 12),
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ]);

        foreach ($catalog as [$name, $watts, $quantity, $hours, $category, $priority, $plannedHours]) {
            $appliance = $household->appliances()->create([
                'appliance_name' => $name, 'wattage' => $watts, 'quantity' => $quantity,
                'hours_per_day' => $hours, 'category' => $category,
            ]);
            $plan->planItems()->create([
                'appliance_id' => $appliance->id, 'planned_hours_per_day' => $plannedHours, 'priority' => $priority,
            ]);
        }
    }

    private function makeRequest(
        Household $household,
        Meter $meter,
        User $householdUser,
        int $adminUserId,
        string $issue,
        string $status,
        int $daysAgo,
        ?Electrician $electrician = null,
    ): ServiceRequest {
        $start = now()->subDays($daysAgo)->setTime(9, 0);
        $steps = [
            'pending' => ['pending'],
            'assigned' => ['pending', 'assigned'],
            'accepted' => ['pending', 'assigned', 'accepted'],
            'in_progress' => ['pending', 'assigned', 'accepted', 'in_progress'],
            'resolved' => ['pending', 'assigned', 'accepted', 'in_progress', 'resolved'],
            'cancelled' => ['pending', 'cancelled'],
        ][$status];

        $request = ServiceRequest::create([
            'household_id' => $household->id,
            'meter_id' => $meter->id,
            'electrician_id' => $electrician?->id,
            'issue_description' => $issue,
            'status' => $status,
            'requested_date' => $start->toDateString(),
            'resolved_date' => $status === 'resolved' ? $start->addDay()->toDateString() : null,
            'scheduled_at' => in_array($status, ['assigned', 'accepted', 'in_progress'], true)
                ? now()->addDay()->setTime(9, 0)
                : null,
            'completion_notes' => $status === 'resolved'
                ? 'Checked the wiring and connections, replaced the damaged part and tested the circuit.'
                : null,
            'cancel_reason' => $status === 'cancelled' ? 'Cancelled by the household' : null,
        ]);

        foreach ($steps as $index => $step) {
            $actor = match ($step) {
                'pending', 'cancelled' => $householdUser->id,
                'assigned' => $adminUserId,
                default => $electrician?->user_id,
            };
            $note = match ($step) {
                'pending' => 'Request submitted',
                'assigned' => 'Assigned to '.$electrician?->user?->name,
                'accepted' => 'Accepted by the electrician',
                'in_progress' => 'Work started',
                'resolved' => $request->completion_notes,
                default => 'Cancelled by the household',
            };
            $time = $start->addHours($index * 3);

            DB::table('service_request_events')->insert([
                'service_request_id' => $request->id,
                'user_id' => $actor,
                'status' => $step,
                'note' => $note,
                'created_at' => $time,
                'updated_at' => $time,
            ]);
        }

        return $request;
    }
}
