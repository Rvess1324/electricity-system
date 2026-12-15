<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Electrician;
use App\Models\Household;
use App\Models\ServiceRating;
use App\Models\ServiceRequest;
use App\Models\UsageRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(): Response
    {
        // --- requests by status
        $statusCounts = ServiceRequest::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = collect(ServiceRequest::STATUSES)
            ->map(fn (string $status) => ['status' => $status, 'count' => (int) ($statusCounts[$status] ?? 0)])
            ->values();

        // --- requests in the last six months (grouped here so it works on any database)
        $start = now()->startOfMonth()->subMonths(5);
        $perMonth = ServiceRequest::where('requested_date', '>=', $start->toDateString())
            ->pluck('requested_date')
            ->countBy(fn ($date) => Carbon::parse((string) $date)->format('Y-m'));

        $byMonth = collect(range(0, 5))
            ->map(function (int $i) use ($start, $perMonth) {
                $month = $start->copy()->addMonths($i);

                return ['label' => $month->format('M Y'), 'count' => (int) ($perMonth[$month->format('Y-m')] ?? 0)];
            })
            ->values();

        // --- how long finished jobs took, in days
        $days = ServiceRequest::where('status', 'resolved')
            ->whereNotNull('resolved_date')
            ->get(['requested_date', 'resolved_date'])
            ->map(fn (ServiceRequest $request) => Carbon::parse((string) $request->requested_date)
                ->diffInDays(Carbon::parse((string) $request->resolved_date)));

        // --- ratings
        $ratingCount = ServiceRating::count();

        // --- best performing electricians
        $electricians = Electrician::query()
            ->with('user')
            ->where('status', Electrician::APPROVED)
            ->withCount(['serviceRequests as resolved_count' => fn ($query) => $query->where('status', 'resolved')])
            ->withAvg('ratings as rating_avg', 'rating')
            ->withCount('ratings as rating_count')
            ->orderByDesc('resolved_count')
            ->limit(5)
            ->get()
            ->map(fn (Electrician $electrician) => [
                'id' => $electrician->id,
                'name' => $electrician->user->name,
                'resolved' => (int) $electrician->getAttribute('resolved_count'),
                'rating_avg' => $electrician->getAttribute('rating_avg') !== null
                    ? round((float) $electrician->getAttribute('rating_avg'), 1)
                    : null,
                'rating_count' => (int) $electrician->getAttribute('rating_count'),
            ]);

        $since = now()->subDays(29)->toDateString();

        return Inertia::render('admin/reports', [
            'totals' => [
                'requests' => ServiceRequest::count(),
                'open' => ServiceRequest::whereIn('status', ServiceRequest::OPEN)->count(),
                'households' => Household::count(),
                'avg_resolve_days' => $days->isEmpty() ? null : round((float) $days->avg(), 1),
            ],
            'by_status' => $byStatus,
            'by_month' => $byMonth,
            'ratings' => [
                'average' => $ratingCount > 0 ? round((float) ServiceRating::avg('rating'), 1) : null,
                'count' => $ratingCount,
                'distribution' => collect(range(5, 1))
                    ->map(fn (int $stars) => ['stars' => $stars, 'count' => ServiceRating::where('rating', $stars)->count()])
                    ->values(),
            ],
            'electricians' => $electricians,
            'usage' => [
                'kwh' => round((float) UsageRecord::where('usage_date', '>=', $since)->sum('kwh_used'), 1),
                'cost' => round((float) UsageRecord::where('usage_date', '>=', $since)->sum('estimated_cost'), 2),
            ],
        ]);
    }
}
