<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive only: new nullable columns, indexes and a history table.
     * Existing statuses (pending, assigned, resolved) keep working as they are.
     */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->after('resolved_date');
            $table->text('completion_notes')->nullable()->after('scheduled_at');
            $table->string('cancel_reason', 255)->nullable()->after('completion_notes');
            $table->index('status');
            $table->index(['electrician_id', 'status']);
        });

        Schema::create('service_request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['service_request_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_events');

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['electrician_id', 'status']);
            $table->dropColumn(['scheduled_at', 'completion_notes', 'cancel_reason']);
        });
    }
};
