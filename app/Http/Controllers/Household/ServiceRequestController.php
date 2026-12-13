<?php

namespace App\Http\Controllers\Household;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Support\ServiceRequestNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    private function household()
    {
        return Auth::user()->household()->firstOrCreate([], ['address' => 'Not set yet']);
    }

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $requests = $this->household()->serviceRequests()
            ->with(['meter', 'electrician.user'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like) {
                    $query->where('issue_description', 'like', $like)
                        ->orWhereHas('meter', fn ($m) => $m->where('meter_no', 'like', $like))
                        ->orWhereHas('electrician.user', fn ($u) => $u->where('name', 'like', $like));
                });
            })
            ->when(
                in_array($status, ServiceRequest::STATUSES, true),
                fn ($query) => $query->where('status', $status),
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($r) => [
                'id' => $r->id,
                'meter_no' => $r->meter->meter_no,
                'issue_description' => $r->issue_description,
                'status' => $r->status,
                'requested_date' => $r->requested_date,
                'resolved_date' => $r->resolved_date,
                'scheduled_at' => $r->scheduled_at?->format('Y-m-d H:i'),
                'electrician' => $r->electrician?->user?->name,
            ]);

        return Inertia::render('household/requests/index', [
            'requests' => $requests,
            'filters' => ['q' => $search, 'status' => $status],
        ]);
    }

    public function create()
    {
        return Inertia::render('household/requests/create', [
            'meters' => $this->household()->meters()->orderBy('meter_no')->get(['id', 'meter_no']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            // must be one of MY meters
            'meter_id' => ['required', Rule::exists('meters', 'id')->where('household_id', $this->household()->id)],
            'issue_description' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        // The server decides the status and the date, never the browser
        $serviceRequest = $this->household()->serviceRequests()->create($data + [
            'status' => 'pending',
            'requested_date' => now()->toDateString(),
        ]);

        $serviceRequest->events()->create([
            'user_id' => $request->user()?->id,
            'status' => 'pending',
            'note' => 'Request submitted',
        ]);

        rescue(fn () => ServiceRequestNotifier::submitted($serviceRequest));

        return redirect()->route('household.requests.index');
    }

    public function show(ServiceRequest $serviceRequest): Response
    {
        abort_unless($serviceRequest->household_id === $this->household()->id, 403);

        $serviceRequest->load(['meter', 'electrician.user', 'events.user', 'rating']);

        return Inertia::render('household/requests/show', [
            'request' => [
                'id' => $serviceRequest->id,
                'meter_no' => $serviceRequest->meter->meter_no,
                'issue_description' => $serviceRequest->issue_description,
                'status' => $serviceRequest->status,
                'requested_date' => $serviceRequest->requested_date,
                'resolved_date' => $serviceRequest->resolved_date,
                'scheduled_at' => $serviceRequest->scheduled_at?->format('Y-m-d H:i'),
                'completion_notes' => $serviceRequest->completion_notes,
                'cancel_reason' => $serviceRequest->cancel_reason,
                'electrician' => $serviceRequest->electrician?->user->name,
                'specialization' => $serviceRequest->electrician?->specialization,
                'can_cancel' => in_array($serviceRequest->status, ['pending', 'assigned', 'accepted'], true),
                'can_rate' => $serviceRequest->status === 'resolved'
                    && $serviceRequest->electrician_id !== null
                    && $serviceRequest->rating === null,
                'rating' => $serviceRequest->rating ? [
                    'rating' => $serviceRequest->rating->rating,
                    'comment' => $serviceRequest->rating->comment,
                ] : null,
                'events' => $serviceRequest->events->map(fn ($e) => [
                    'id' => $e->id,
                    'status' => $e->status,
                    'note' => $e->note,
                    'by' => $e->user?->name,
                    'at' => $e->created_at?->format('Y-m-d H:i'),
                ])->values(),
            ],
        ]);
    }

    public function destroy(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->household_id === $this->household()->id, 403);
        abort_unless(
            in_array($serviceRequest->status, ['pending', 'assigned', 'accepted'], true),
            403,
            'This request can no longer be cancelled.',
        );

        // Cancelled, not deleted, so the household keeps its history.
        $serviceRequest->transitionTo('cancelled', $request->user(), 'Cancelled by the household', [
            'cancel_reason' => 'Cancelled by the household',
        ]);

        return redirect()->route('household.requests.index');
    }

    public function rate(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        abort_unless($serviceRequest->household_id === $this->household()->id, 403);
        abort_unless(
            $serviceRequest->status === 'resolved' && $serviceRequest->electrician_id !== null,
            403,
            'Only finished jobs can be rated.',
        );
        abort_if($serviceRequest->rating()->exists(), 422, 'This job has already been rated.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $rating = $serviceRequest->rating()->create([
            'household_id' => $serviceRequest->household_id,
            'electrician_id' => $serviceRequest->electrician_id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        rescue(fn () => ServiceRequestNotifier::rated($serviceRequest, $rating));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Thank you for your rating.']);

        return back();
    }
}
