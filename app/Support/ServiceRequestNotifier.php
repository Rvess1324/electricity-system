<?php

namespace App\Support;

use App\Models\ServiceRating;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestUpdated;

/**
 * Decides who is told what when a service request changes.
 */
class ServiceRequestNotifier
{
    /** A household sent a new request: tell the administrators. */
    public static function submitted(ServiceRequest $request): void
    {
        $request->loadMissing('household.user');
        $name = $request->household->user->name;

        User::where('role', 'admin')->get()->each(
            fn (User $admin) => $admin->notify(new ServiceRequestUpdated(
                "New service request #{$request->id} from {$name}.",
                '/admin/requests',
                'pending',
                $request->id,
            )),
        );
    }

    /** The status changed. The person who made the change is not notified. */
    public static function statusChanged(ServiceRequest $request, string $status, ?User $by = null): void
    {
        $request->loadMissing(['household.user', 'electrician.user']);

        $household = $request->household->user;
        $electrician = $request->electrician?->user;
        $when = $request->scheduled_at ? ' Appointment: '.$request->scheduled_at->format('Y-m-d H:i').'.' : '';
        $householdUrl = "/household/requests/{$request->id}";

        $tell = function (?User $user, string $message, string $url) use ($by, $request, $status): void {
            if ($user === null || $user->is($by)) {
                return;
            }

            $user->notify(new ServiceRequestUpdated($message, $url, $status, $request->id));
        };

        switch ($status) {
            case 'assigned':
                $tell($electrician, "New job assigned to you: request #{$request->id}.{$when}", '/electrician/requests');
                $tell($household, "An electrician was assigned to your request #{$request->id}.{$when}", $householdUrl);
                break;
            case 'accepted':
                $tell($household, "{$electrician?->name} accepted your request #{$request->id}.", $householdUrl);
                break;
            case 'in_progress':
                $tell($household, "Work has started on your request #{$request->id}.", $householdUrl);
                break;
            case 'resolved':
                $tell($household, "Your request #{$request->id} is completed. Please rate the service.", $householdUrl);
                break;
            case 'cancelled':
                $tell($household, "Your request #{$request->id} was cancelled.", $householdUrl);
                $tell($electrician, "Request #{$request->id} was cancelled.", '/electrician/requests');
                break;
        }
    }

    /** The household rated the job: tell the electrician. */
    public static function rated(ServiceRequest $request, ServiceRating $rating): void
    {
        $request->loadMissing('electrician.user');
        $electrician = $request->electrician?->user;

        $electrician?->notify(new ServiceRequestUpdated(
            "You received {$rating->rating}/5 for request #{$request->id}.",
            '/electrician/requests',
            'rated',
            $request->id,
        ));
    }
}
