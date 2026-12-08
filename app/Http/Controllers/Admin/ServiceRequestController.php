<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Electrician;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ServiceRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $requests = ServiceRequest::with(['household.user', 'meter', 'electrician.user'])
            ->when(
                in_array($status, ServiceRequest::STATUSES, true),
                fn ($query) => $query->where('status', $status),
            )
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like) {
                    $query->where('issue_description', 'like', $like)
                        ->orWhereHas('meter', fn ($m) => $m->where('meter_no', 'like', $like))
                        ->orWhereHas('household.user', fn ($u) => $u->where('name', 'like', $like));
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($r) => [
                'id' => $r->id,
                'household' => $r->household->user->name,
                'address' => $r->household->address,
                'meter_no' => $r->meter->meter_no,
                'issue_description' => $r->issue_description,
                'status' => $r->status,
                'requested_date' => $r->requested_date,
                'resolved_date' => $r->resolved_date,
                'scheduled_at' => $r->scheduled_at?->format('Y-m-d\TH:i'),
                'electrician_id' => $r->electrician_id,
                'electrician' => $r->electrician?->user?->name,
            ]);

        $electricians = Electrician::with('user')->where('status', Electrician::APPROVED)->get()->map(fn ($e) => [
            'id' => $e->id,
            'name' => $e->user->name,
            'specialization' => $e->specialization,
        ]);

        return Inertia::render('admin/requests/index', [
            'requests' => $requests,
            'electricians' => $electricians,
            'filters' => ['q' => $search, 'status' => $status],
        ]);
    }

    public function assign(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($serviceRequest->canMoveTo('assigned'), 422, 'This request can no longer be assigned.');

        $data = $request->validate([
            'electrician_id' => ['required', Rule::exists('electricians', 'id')->where('status', Electrician::APPROVED)],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $electrician = Electrician::with('user')->findOrFail((int) $data['electrician_id']);

        $serviceRequest->transitionTo('assigned', $request->user(), 'Assigned to '.$electrician->user->name, [
            'electrician_id' => $electrician->id,
            'scheduled_at' => $data['scheduled_at'] ?? null,
        ]);

        return back();
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $reason = $data['reason'] ?? 'Cancelled by an administrator';

        $serviceRequest->transitionTo('cancelled', $request->user(), $reason, ['cancel_reason' => $reason]);

        return back();
    }
}
