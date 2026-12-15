import { useConfirm } from '@/hooks/use-confirm';
import ListToolbar from '@/components/list-toolbar';
import Pagination, { type Paginated } from '@/components/pagination';
import StatusBadge from '@/components/status-badge';
import { Head, Link, router } from '@inertiajs/react';

type Req = {
    id: number;
    meter_no: string;
    issue_description: string;
    status: string;
    requested_date: string;
    resolved_date: string | null;
    electrician: string | null;
    scheduled_at: string | null;
};

export default function Index({ requests }: { requests: Paginated<Req> }) {
    const { ask, dialog } = useConfirm();

    function cancel(r: Req) {
        ask({
            title: 'Cancel service request',
            description: `Cancel the request for meter ${r.meter_no}?`,
            confirmLabel: 'Cancel request',
            cancelLabel: 'Keep request',
            destructive: true,
            onConfirm: () => {
                router.delete(`/household/requests/${r.id}`, {
                    preserveScroll: true,
                    onSuccess: () => router.flushAll(),
                });
            },
        });
    }

    return (
        <>
            <Head title="Service Requests" />
            {dialog}
            <div className="p-4 md:p-8">
                <div className="mb-4 flex items-center justify-between">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        My Service Requests
                    </h1>
                    <Link
                        href="/household/requests/create"
                        className="rounded-md bg-primary px-4 py-2 text-primary-foreground hover:bg-primary/90"
                    >
                        New request
                    </Link>
                </div>

                <ListToolbar
                    options={[
                        'pending',
                        'assigned',
                        'accepted',
                        'in_progress',
                        'resolved',
                        'cancelled',
                    ]}
                    placeholder="Search..."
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
                                <p className="font-semibold">
                                    Meter {r.meter_no}
                                </p>
                                <StatusBadge status={r.status} />
                            </div>
                            <p className="mt-2 text-sm">
                                {r.issue_description}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Requested {r.requested_date}
                                {r.electrician ? ` · ${r.electrician}` : ''}
                                {r.scheduled_at
                                    ? ` · Appointment ${r.scheduled_at}`
                                    : ''}
                            </p>
                            <div className="mt-3 flex items-center gap-4 text-sm">
                                <Link
                                    href={`/household/requests/${r.id}`}
                                    className="font-medium underline"
                                >
                                    View
                                </Link>
                                {['pending', 'assigned', 'accepted'].includes(
                                    r.status,
                                ) && (
                                    <button
                                        onClick={() => cancel(r)}
                                        className="text-red-600 underline dark:text-red-400"
                                    >
                                        Cancel
                                    </button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>

                <div className="hidden overflow-x-auto rounded-xl border bg-card shadow-xs md:block">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/50">
                            <tr>
                                <th className="p-3 font-medium">Meter</th>
                                <th className="p-3 font-medium">Issue</th>
                                <th className="p-3 font-medium">Status</th>
                                <th className="p-3 font-medium">Electrician</th>
                                <th className="p-3 font-medium">Requested</th>
                                <th className="p-3 font-medium">Resolved</th>
                                <th className="p-3 font-medium"></th>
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
                                    <td className="p-3">{r.meter_no}</td>
                                    <td className="p-3">
                                        {r.issue_description}
                                    </td>
                                    <td className="p-3">
                                        <StatusBadge status={r.status} />
                                    </td>
                                    <td className="p-3">
                                        {r.electrician ?? '-'}
                                    </td>
                                    <td className="p-3">{r.requested_date}</td>
                                    <td className="p-3">
                                        {r.resolved_date ?? '-'}
                                    </td>
                                    <td className="space-x-3 p-3 text-right">
                                        <Link
                                            href={`/household/requests/${r.id}`}
                                            className="underline"
                                        >
                                            View
                                        </Link>
                                        {[
                                            'pending',
                                            'assigned',
                                            'accepted',
                                        ].includes(r.status) && (
                                            <button
                                                onClick={() => cancel(r)}
                                                className="text-red-600 underline dark:text-red-400"
                                            >
                                                Cancel
                                            </button>
                                        )}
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
