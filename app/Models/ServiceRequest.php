<?php

namespace App\Models;

use App\Support\ServiceRequestNotifier;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * @property CarbonInterface|null $scheduled_at
 */
class ServiceRequest extends Model
{
    public const STATUSES = ['pending', 'assigned', 'accepted', 'in_progress', 'resolved', 'cancelled'];

    /** Statuses where an electrician is expected to be working on it. */
    public const ACTIVE = ['assigned', 'accepted', 'in_progress'];

    /** Statuses that are not finished yet. */
    public const OPEN = ['pending', 'assigned', 'accepted', 'in_progress'];

    /** The one place that defines which status may follow which. */
    private const TRANSITIONS = [
        'pending' => ['assigned', 'cancelled'],
        'assigned' => ['assigned', 'accepted', 'cancelled'], // assigned -> assigned = reassign
        'accepted' => ['assigned', 'in_progress', 'cancelled'],
        'in_progress' => ['resolved', 'cancelled'],
        'resolved' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'household_id', 'meter_id', 'electrician_id', 'issue_description', 'status',
        'requested_date', 'resolved_date', 'scheduled_at', 'completion_notes', 'cancel_reason',
    ];

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<Meter, $this> */
    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }

    /** @return BelongsTo<Electrician, $this> */
    public function electrician(): BelongsTo
    {
        return $this->belongsTo(Electrician::class);
    }

    /** @return HasMany<ServiceRequestEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ServiceRequestEvent::class)->orderBy('id');
    }

    /** @return HasOne<ServiceRating, $this> */
    public function rating(): HasOne
    {
        return $this->hasOne(ServiceRating::class);
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Change the status and record it in the history, or fail with 422.
     *
     * @param  array<string, mixed>  $attributes  extra columns to save together with the status
     */
    public function transitionTo(string $status, ?User $by = null, ?string $note = null, array $attributes = []): void
    {
        abort_unless($this->canMoveTo($status), 422, "This request cannot move from {$this->status} to {$status}.");

        DB::transaction(function () use ($status, $by, $note, $attributes) {
            $this->update($attributes + ['status' => $status]);
            $this->events()->create(['user_id' => $by?->id, 'status' => $status, 'note' => $note]);
        });

        // A failed notice must never undo or block the status change itself.
        rescue(fn () => ServiceRequestNotifier::statusChanged($this, $status, $by));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }
}
