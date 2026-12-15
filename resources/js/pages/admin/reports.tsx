import { Head } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import StarRating from '@/components/star-rating';
import StatCard from '@/components/stat-card';
import { peso } from '@/lib/currency';

type Props = {
    totals: {
        requests: number;
        open: number;
        households: number;
        avg_resolve_days: number | null;
    };
    by_status: { status: string; count: number }[];
    by_month: { label: string; count: number }[];
    ratings: {
        average: number | null;
        count: number;
        distribution: { stars: number; count: number }[];
    };
    electricians: {
        id: number;
        name: string;
        resolved: number;
        rating_avg: number | null;
        rating_count: number;
    }[];
    top_households: {
        id: number;
        name: string;
        address: string;
        readings: number;
        total_kwh: number;
        total_cost: number;
    }[];
    usage: { kwh: number; cost: number };
};

function HorizontalBar({
    label,
    value,
    max,
}: {
    label: string;
    value: number;
    max: number;
}) {
    const width =
        max > 0 ? Math.max((value / max) * 100, value > 0 ? 4 : 0) : 0;

    return (
        <div className="flex items-center gap-3 text-sm">
            <span className="w-24 shrink-0 capitalize">
                {label.replace('_', ' ')}
            </span>
            <div className="h-3 flex-1 rounded-full bg-muted">
                <div
                    className="h-3 rounded-full bg-primary"
                    style={{ width: `${width}%` }}
                />
            </div>
            <span className="w-8 text-right tabular-nums">{value}</span>
        </div>
    );
}

export default function Reports({
    totals,
    by_status,
    by_month,
    ratings,
    electricians,
    top_households,
    usage,
}: Props) {
    const maxStatus = Math.max(0, ...by_status.map((s) => s.count));
    const maxMonth = Math.max(0, ...by_month.map((m) => m.count));
    const maxStars = Math.max(0, ...ratings.distribution.map((d) => d.count));

    return (
        <>
            <Head title="Reports" />
            <div className="space-y-8 p-4 md:p-8">
                <PageHeader
                    title="Reports"
                    description="Figures calculated from the real records in the system."
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Total requests"
                        value={totals.requests}
                        hint={`${totals.open} still open`}
                    />
                    <StatCard label="Households" value={totals.households} />
                    <StatCard
                        label="Average time to finish"
                        value={
                            totals.avg_resolve_days !== null
                                ? `${totals.avg_resolve_days} days`
                                : '-'
                        }
                        hint="From request to completed"
                    />
                    <StatCard
                        label="Average rating"
                        value={
                            ratings.average !== null
                                ? `${ratings.average.toFixed(1)} / 5`
                                : 'No ratings yet'
                        }
                        hint={`${ratings.count} rating${ratings.count === 1 ? '' : 's'}`}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="rounded-xl border bg-card p-5 shadow-xs">
                        <h2 className="mb-4 font-semibold">
                            Requests by status
                        </h2>
                        <div className="space-y-3">
                            {by_status.map((s) => (
                                <HorizontalBar
                                    key={s.status}
                                    label={s.status}
                                    value={s.count}
                                    max={maxStatus}
                                />
                            ))}
                        </div>
                    </section>

                    <section className="rounded-xl border bg-card p-5 shadow-xs">
                        <h2 className="mb-4 font-semibold">
                            Requests in the last 6 months
                        </h2>
                        <div className="flex h-40 items-end gap-3">
                            {by_month.map((m) => (
                                <div
                                    key={m.label}
                                    className="flex flex-1 flex-col items-center justify-end gap-1"
                                >
                                    <span className="text-xs tabular-nums">
                                        {m.count}
                                    </span>
                                    <div
                                        className="w-full rounded-t bg-sidebar-primary"
                                        style={{
                                            height: `${maxMonth > 0 ? Math.max((m.count / maxMonth) * 100, m.count > 0 ? 4 : 0) : 0}%`,
                                        }}
                                    />
                                    <span className="text-[11px] text-muted-foreground">
                                        {m.label}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="rounded-xl border bg-card p-5 shadow-xs">
                        <h2 className="mb-4 font-semibold">Ratings given</h2>
                        {ratings.count === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Households can rate a job once it is completed.
                            </p>
                        ) : (
                            <div className="space-y-3">
                                {ratings.distribution.map((d) => (
                                    <HorizontalBar
                                        key={d.stars}
                                        label={`${d.stars} stars`}
                                        value={d.count}
                                        max={maxStars}
                                    />
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="rounded-xl border bg-card p-5 shadow-xs">
                        <h2 className="mb-1 font-semibold">
                            Recorded usage, last 30 days
                        </h2>
                        <p className="text-2xl font-semibold tabular-nums">
                            {usage.kwh.toFixed(1)} kWh
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Estimated cost {peso(usage.cost)} (estimate, not a
                            bill)
                        </p>
                    </section>
                </div>

                <section>
                    <h2 className="mb-3 text-lg font-semibold">
                        Electricians by finished jobs
                    </h2>
                    <div className="overflow-x-auto rounded-xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/50 text-muted-foreground">
                                <tr>
                                    <th className="p-3 font-medium">
                                        Electrician
                                    </th>
                                    <th className="p-3 font-medium">
                                        Finished jobs
                                    </th>
                                    <th className="p-3 font-medium">Rating</th>
                                </tr>
                            </thead>
                            <tbody>
                                {electricians.length === 0 && (
                                    <tr>
                                        <td
                                            className="p-6 text-center text-muted-foreground"
                                            colSpan={3}
                                        >
                                            No approved electricians yet.
                                        </td>
                                    </tr>
                                )}
                                {electricians.map((e) => (
                                    <tr
                                        key={e.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="p-3">{e.name}</td>
                                        <td className="p-3">{e.resolved}</td>
                                        <td className="p-3">
                                            {e.rating_avg !== null ? (
                                                <span className="inline-flex items-center gap-2">
                                                    <StarRating
                                                        value={Math.round(
                                                            e.rating_avg,
                                                        )}
                                                        size="sm"
                                                    />
                                                    {e.rating_avg.toFixed(1)} (
                                                    {e.rating_count})
                                                </span>
                                            ) : (
                                                '-'
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <h2 className="mb-3 text-lg font-semibold">
                        Top households by usage (last 30 days)
                    </h2>
                    <div className="overflow-x-auto rounded-xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/50 text-muted-foreground">
                                <tr>
                                    <th className="p-3 font-medium">
                                        Household
                                    </th>
                                    <th className="p-3 font-medium">Address</th>
                                    <th className="p-3 font-medium">
                                        Readings
                                    </th>
                                    <th className="p-3 font-medium">
                                        Total usage
                                    </th>
                                    <th className="p-3 font-medium">
                                        Estimated cost
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {top_households.length === 0 && (
                                    <tr>
                                        <td
                                            className="p-6 text-center text-muted-foreground"
                                            colSpan={5}
                                        >
                                            No recorded usage in the last 30
                                            days.
                                        </td>
                                    </tr>
                                )}
                                {top_households.map((h) => (
                                    <tr
                                        key={h.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="p-3">{h.name}</td>
                                        <td className="p-3 text-muted-foreground">
                                            {h.address}
                                        </td>
                                        <td className="p-3 tabular-nums">
                                            {h.readings}
                                        </td>
                                        <td className="p-3 tabular-nums">
                                            {h.total_kwh.toFixed(1)} kWh
                                        </td>
                                        <td className="p-3 tabular-nums">
                                            {peso(h.total_cost)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </>
    );
}
