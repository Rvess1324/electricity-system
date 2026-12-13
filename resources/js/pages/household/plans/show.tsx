import { useConfirm } from '@/hooks/use-confirm';
import { peso } from '@/lib/currency';
import { Head, Link, router } from '@inertiajs/react';

type Plan = {
    id: number;
    plan_name: string;
    monthly_kwh_target: number | string;
    monthly_budget: number | string;
    start_date: string;
    end_date: string;
};

type Item = {
    id: number;
    appliance_name: string;
    wattage: number;
    quantity: number;
    usual_hours_per_day: number | string;
    planned_hours_per_day: number | string;
    priority: string;
    planned_kwh: number;
};

type Summary = {
    planned_kwh: number;
    usual_kwh: number;
    saving_kwh: number;
    planned_cost: number;
    kwh_ok: boolean;
    budget_ok: boolean;
    actual_total: number | null;
    actual_monthly: number | null;
    actual_ok: boolean | null;
};

function Badge({ ok, yes, no }: { ok: boolean; yes: string; no: string }) {
    return (
        <span
            className={`rounded px-2 py-0.5 text-xs font-medium ${ok ? 'bg-success-soft text-success' : 'bg-destructive/10 text-destructive-foreground'}`}
        >
            {ok ? yes : no}
        </span>
    );
}

export default function Show({
    plan,
    items,
    summary,
    rate,
}: {
    plan: Plan;
    items: Item[];
    summary: Summary;
    rate: number;
}) {
    const { ask, dialog } = useConfirm();

    function remove(i: Item) {
        ask({
            title: 'Remove from plan',
            description: `Remove ${i.appliance_name} from this plan?`,
            confirmLabel: 'Remove',
            destructive: true,
            onConfirm: () => {
                router.delete(`/household/plans/${plan.id}/items/${i.id}`);
            },
        });
    }

    const card = 'rounded-xl border bg-card shadow-xs p-4';

    return (
        <>
            <Head title={plan.plan_name} />
            {dialog}
            <div className="space-y-6 p-4 md:p-8">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {plan.plan_name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {plan.start_date} to {plan.end_date} · rate{' '}
                            {peso(rate)} per kWh (estimate)
                        </p>
                    </div>
                    <div className="space-x-3">
                        <Link
                            href={`/household/plans/${plan.id}/edit`}
                            className="underline"
                        >
                            Edit plan
                        </Link>
                        <Link href="/household/plans" className="underline">
                            All plans
                        </Link>
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    <div className={card}>
                        <p className="text-sm text-muted-foreground">
                            Planned kWh / month
                        </p>
                        <p className="text-2xl font-semibold tracking-tight">
                            {summary.planned_kwh.toFixed(1)}
                        </p>
                        <p className="mb-2 text-sm">
                            Target: {Number(plan.monthly_kwh_target).toFixed(1)}
                        </p>
                        <Badge
                            ok={summary.kwh_ok}
                            yes="Within target"
                            no="Over target"
                        />
                    </div>

                    <div className={card}>
                        <p className="text-sm text-muted-foreground">
                            Planned cost / month
                        </p>
                        <p className="text-2xl font-semibold tracking-tight">
                            {peso(summary.planned_cost)}
                        </p>
                        <p className="mb-2 text-sm">
                            Budget: {peso(plan.monthly_budget)}
                        </p>
                        <Badge
                            ok={summary.budget_ok}
                            yes="Within budget"
                            no="Over budget"
                        />
                    </div>

                    <div className={card}>
                        <p className="text-sm text-muted-foreground">
                            Actual usage (meters)
                        </p>
                        {summary.actual_monthly === null ? (
                            <p className="text-sm">
                                No usage records found in this plan's period, so
                                there is no actual data to compare.
                            </p>
                        ) : (
                            <>
                                <p className="text-2xl font-semibold tracking-tight">
                                    {summary.actual_monthly.toFixed(1)} kWh / 30
                                    days
                                </p>
                                <p className="mb-2 text-sm">
                                    Recorded so far in the period:{' '}
                                    {summary.actual_total?.toFixed(1)} kWh
                                </p>
                                <Badge
                                    ok={!!summary.actual_ok}
                                    yes="Actual is within target"
                                    no="Actual is over target"
                                />
                            </>
                        )}
                    </div>
                </div>

                <p className="text-sm">
                    Your appliances at their usual hours would use{' '}
                    <b>{summary.usual_kwh.toFixed(1)} kWh</b>; this plan uses{' '}
                    <b>{summary.planned_kwh.toFixed(1)} kWh</b>
                    {summary.saving_kwh >= 0 ? (
                        <>
                            , saving <b>{summary.saving_kwh.toFixed(1)} kWh</b>.
                        </>
                    ) : (
                        <>
                            , which is{' '}
                            <b>
                                {Math.abs(summary.saving_kwh).toFixed(1)} kWh
                                more
                            </b>
                            .
                        </>
                    )}
                </p>

                <div>
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="text-xl font-semibold">Plan items</h2>
                        <Link
                            href={`/household/plans/${plan.id}/items/create`}
                            className="rounded-md bg-primary px-4 py-2 text-primary-foreground hover:bg-primary/90"
                        >
                            Add appliance
                        </Link>
                    </div>

                    <div className="overflow-x-auto rounded-xl border bg-card shadow-xs">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th className="p-3 font-medium">
                                        Appliance
                                    </th>
                                    <th className="p-3 font-medium">Watts</th>
                                    <th className="p-3 font-medium">Qty</th>
                                    <th className="p-3 font-medium">
                                        Usual hrs/day
                                    </th>
                                    <th className="p-3 font-medium">
                                        Planned hrs/day
                                    </th>
                                    <th className="p-3 font-medium">
                                        Priority
                                    </th>
                                    <th className="p-3 font-medium">
                                        Planned kWh/month
                                    </th>
                                    <th className="p-3 font-medium"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {items.length === 0 && (
                                    <tr>
                                        <td className="p-3" colSpan={8}>
                                            No appliances in this plan yet.
                                        </td>
                                    </tr>
                                )}
                                {items.map((i) => (
                                    <tr
                                        key={i.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="p-3">
                                            {i.appliance_name}
                                        </td>
                                        <td className="p-3">{i.wattage}</td>
                                        <td className="p-3">{i.quantity}</td>
                                        <td className="p-3">
                                            {i.usual_hours_per_day}
                                        </td>
                                        <td className="p-3">
                                            {i.planned_hours_per_day}
                                        </td>
                                        <td className="p-3 capitalize">
                                            {i.priority}
                                        </td>
                                        <td className="p-3">
                                            {i.planned_kwh.toFixed(1)}
                                        </td>
                                        <td className="space-x-3 p-3 text-right">
                                            <Link
                                                href={`/household/plans/${plan.id}/items/${i.id}/edit`}
                                                className="underline"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                onClick={() => remove(i)}
                                                className="text-red-600 underline"
                                            >
                                                Remove
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
