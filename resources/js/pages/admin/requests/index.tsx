import ListToolbar from '@/components/list-toolbar';
import Pagination, { type Paginated } from '@/components/pagination';
import StatusBadge from '@/components/status-badge';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useConfirm } from '@/hooks/use-confirm';

type Req = {
    id: number;
    household: string;
    address: string;
    meter_no: string;
    issue_description: string;
    status: string;
    requested_date: string;
    resolved_date: string | null;
    scheduled_at: string | null;
    electrician_id: number | null;
    electrician: string | null;
};

type Electrician = { id: number; name: string; specialization: string | null };

const FINAL = ['resolved', 'cancelled'];

function AssignCell({
    r,
    electricians,
}: {
    r: Req;
    electricians: Electrician[];
}) {
    const [value, setValue] = useState(r.electrician_id?.toString() ?? '');
    const [when, setWhen] = useState(r.scheduled_at ?? '');
    const { ask, dialog } = useConfirm();

    if (FINAL.includes(r.status)) {
        return <span>{r.electrician ?? '-'}</span>;
    }

    const canAssign = ['pending', 'assigned', 'accepted'].includes(r.status);
    const unchanged =
        value === (r.electrician_id?.toString() ?? '') &&
        when === (r.scheduled_at ?? '') &&
        r.status !== 'pending';

    function assign() {
        router.patch(
            `/admin/requests/${r.id}/assign`,
            { electrician_id: value, scheduled_at: when || null },
            {
                preserveScroll: true,
                onSuccess: () => router.flushAll(),
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ??
                            'Could not assign the request.',
                    ),
            },
        );
    }

    function cancel() {
        ask({
            title: 'Cancel this request',
            description: `Cancel the service request for meter ${r.meter_no}? The household will see it as cancelled.`,
            confirmLabel: 'Cancel request',
            cancelLabel: 'Keep request',
            destructive: true,
            onConfirm: () => {
                router.patch(
                    `/admin/requests/${r.id}/cancel`,
                    {},
                    {
                        preserveScroll: true,
                        onSuccess: () => router.flushAll(),
                    },
                );
            },
        });
    }

    return (
        <div className="flex flex-col gap-2">
            {dialog}
            {canAssign ? (
                <div className="flex flex-wrap items-center gap-2">
                    <select
                        className="rounded-md border bg-background px-2 py-1"
                        value={value}
                        onChange={(e) => setValue(e.target.value)}
                    >
                        <option value="">Choose...</option>
                        {electricians.map((e) => (
                            <option key={e.id} value={e.id}>
                                {e.name}
                            </option>
                        ))}
                    </select>
                    <input
                        type="datetime-local"
                        className="rounded-md border bg-background px-2 py-1"
                        value={when}
                        onChange={(e) => setWhen(e.target.value)}
                        aria-label="Appointment"
                    />
                    <button
                        onClick={assign}
                        disabled={!value || unchanged}
                        className="rounded-md bg-primary px-3 py-1 text-primary-foreground hover:bg-primary/90 disabled:opacity-40"
                    >
                        {r.status === 'pending' ? 'Assign' : 'Reassign'}
                    </button>
                </div>
            ) : (
                <span>
                    {r.electrician ?? '-'}
                    {r.scheduled_at
                        ? ` · ${r.scheduled_at.replace('T', ' ')}`
                        : ''}
                </span>
            )}
            <button
                onClick={cancel}
                className="self-start text-sm text-red-600 underline dark:text-red-400"
            >
                Cancel request
            </button>
        </div>
    );
}

export default function Index({
    requests,
    electricians,
}: {
    requests: Paginated<Req>;
    electricians: Electrician[];
}) {
    return (
        <>
            <Head title="Service Requests" />
            <div className="p-4 md:p-8">
                <h1 className="mb-4 text-2xl font-semibold tracking-tight">
                    All Service Requests
                </h1>

                <ListToolbar
                    options={[
                        'pending',
                        'assigned',
                        'accepted',
                        'in_progress',
                        'resolved',
                        'cancelled',
                    ]}
                    placeholder="Search household, meter or issue..."
                />
                <div className="space-y-3 md:hidden">
                    {requests.data.length === 0 && (
                        <p className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                            No service requests found.
                        </p>
                    )}
                    {requests.data.map((r) => (
                        <div
                            key={r.id}
                            className="rounded-xl border bg-card p-4 shadow-xs"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="font-semibold">
                                        {r.household}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {r.address}
                                    </p>
                                </div>
                                <StatusBadge status={r.status} />
                            </div>
                            <p className="mt-2 text-sm">
                                {r.issue_description}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Meter {r.meter_no} · Requested{' '}
                                {r.requested_date}
                            </p>
                            <div className="mt-3 border-t pt-3">
                                <AssignCell r={r} electricians={electricians} />
                            </div>
                        </div>
                    ))}
                </div>

                <div className="hidden overflow-x-auto rounded-xl border bg-card shadow-xs md:block">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/50">
                            <tr>
                                <th className="p-3 font-medium">Household</th>
                                <th className="p-3 font-medium">Meter</th>
                                <th className="p-3 font-medium">Issue</th>
                                <th className="p-3 font-medium">Status</th>
                                <th className="p-3 font-medium">Requested</th>
                                <th className="p-3 font-medium">Resolved</th>
                                <th className="p-3 font-medium">Electrician</th>
                            </tr>
                        </thead>
                        <tbody>
                            {requests.data.length === 0 && (
                                <tr>
                                    <td className="p-3" colSpan={7}>
                                        No service requests yet.
                                    </td>
                                </tr>
                            )}
                            {requests.data.map((r) => (
                                <tr
                                    key={r.id}
                                    className="border-b last:border-0"
                                >
                                    <td className="p-3">
                                        {r.household}
                                        <br />
                                        <span className="text-xs text-muted-foreground">
                                            {r.address}
                                        </span>
                                    </td>
                                    <td className="p-3">{r.meter_no}</td>
                                    <td className="p-3">
                                        {r.issue_description}
                                    </td>
                                    <td className="p-3">
                                        <StatusBadge status={r.status} />
                                    </td>
                                    <td className="p-3">{r.requested_date}</td>
                                    <td className="p-3">
                                        {r.resolved_date ?? '-'}
                                    </td>
                                    <td className="p-3">
                                        <AssignCell
                                            r={r}
                                            electricians={electricians}
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <Pagination page={requests} />
            </div>
        </>
    );
}
