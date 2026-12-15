<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('electricians', function (Blueprint $table) {
            $table->foreign('reviewed_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        $this->addCheckConstraints();
        $this->createViews();
    }

    public function down(): void
    {
        $this->dropViews();
        $this->dropCheckConstraints();

        Schema::table('electricians', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
        });
    }

    private function addCheckConstraints(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            return;
        }

        $constraints = [
            ['service_ratings', 'chk_service_ratings_range', 'rating >= 1 AND rating <= 5'],
            ['usage_records', 'chk_usage_records_non_negative', 'kwh_used >= 0 AND estimated_cost >= 0'],
            ['appliances', 'chk_appliances_valid', 'wattage > 0 AND quantity >= 1 AND hours_per_day >= 0 AND hours_per_day <= 24'],
            ['energy_plans', 'chk_energy_plans_valid', 'monthly_kwh_target >= 0 AND monthly_budget >= 0 AND end_date >= start_date'],
            ['plan_items', 'chk_plan_items_hours', 'planned_hours_per_day >= 0 AND planned_hours_per_day <= 24'],
            ['service_requests', 'chk_service_requests_status', "status IN ('pending', 'assigned', 'accepted', 'in_progress', 'resolved', 'cancelled')"],
            ['electricians', 'chk_electricians_status', "status IN ('pending', 'approved', 'rejected', 'suspended')"],
        ];

        foreach ($constraints as [$table, $name, $expression]) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    private function dropCheckConstraints(): void
    {
        $driver = DB::getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            return;
        }

        $constraints = [
            ['service_ratings', 'chk_service_ratings_range'],
            ['usage_records', 'chk_usage_records_non_negative'],
            ['appliances', 'chk_appliances_valid'],
            ['energy_plans', 'chk_energy_plans_valid'],
            ['plan_items', 'chk_plan_items_hours'],
            ['service_requests', 'chk_service_requests_status'],
            ['electricians', 'chk_electricians_status'],
        ];

        foreach ($constraints as [$table, $name]) {
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            } else {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
            }
        }
    }

    private function createViews(): void
    {
        $this->dropViews();

        DB::statement('
            CREATE VIEW vw_electrician_performance AS
            SELECT
                e.id AS electrician_id,
                u.name AS electrician_name,
                e.license_no,
                e.status AS approval_status,
                COUNT(DISTINCT CASE WHEN sr.status = \'resolved\' THEN sr.id END) AS resolved_jobs,
                COUNT(DISTINCT CASE WHEN sr.status IN (\'assigned\', \'accepted\', \'in_progress\') THEN sr.id END) AS active_jobs,
                COUNT(r.id) AS rating_count,
                ROUND(AVG(r.rating), 2) AS avg_rating
            FROM electricians e
            INNER JOIN users u ON u.id = e.user_id
            LEFT JOIN service_requests sr ON sr.electrician_id = e.id
            LEFT JOIN service_ratings r ON r.service_request_id = sr.id
            GROUP BY e.id, u.name, e.license_no, e.status
        ');

        DB::statement('
            CREATE VIEW vw_household_usage_summary AS
            SELECT
                h.id AS household_id,
                u.name AS household_name,
                h.address,
                COUNT(DISTINCT m.id) AS meter_count,
                COUNT(ur.id) AS reading_count,
                COALESCE(SUM(ur.kwh_used), 0) AS total_kwh,
                COALESCE(SUM(ur.estimated_cost), 0) AS total_estimated_cost
            FROM households h
            INNER JOIN users u ON u.id = h.user_id
            LEFT JOIN meters m ON m.household_id = h.id
            LEFT JOIN usage_records ur ON ur.meter_id = m.id
            GROUP BY h.id, u.name, h.address
        ');

        DB::statement('
            CREATE VIEW vw_service_request_details AS
            SELECT
                sr.id AS service_request_id,
                hu.name AS household_name,
                h.address AS household_address,
                m.meter_no,
                eu.name AS electrician_name,
                sr.status,
                sr.requested_date,
                sr.resolved_date,
                sr.scheduled_at,
                sr.issue_description
            FROM service_requests sr
            INNER JOIN households h ON h.id = sr.household_id
            INNER JOIN users hu ON hu.id = h.user_id
            INNER JOIN meters m ON m.id = sr.meter_id
            LEFT JOIN electricians e ON e.id = sr.electrician_id
            LEFT JOIN users eu ON eu.id = e.user_id
        ');
    }

    private function dropViews(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_service_request_details');
        DB::statement('DROP VIEW IF EXISTS vw_household_usage_summary');
        DB::statement('DROP VIEW IF EXISTS vw_electrician_performance');
    }
};
