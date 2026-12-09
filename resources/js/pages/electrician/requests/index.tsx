import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import CompleteJobDialog from '@/components/complete-job-dialog';
import ListToolbar from '@/components/list-toolbar';
import Pagination, { type Paginated } from '@/components/pagination';
import StarRating from '@/components/star-rating';
import StatusBadge from '@/components/status-badge';

type Req = {
    id: number;
    household: string;
    address: string;
    phone_no: string | null;
    meter_no: string;
    issue_description: string;
    status: string;
    requested_date: string;
    resolved_date: string | null;
    scheduled_at: string | null;
    completion_notes: string | null;
    rating: number | null;
    rating_comment: string | null;
};

const buttonClass =
    'h-10 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90';

function JobActions({ r, full = false }: { r: Req; full?: boolean }) {
    const [completing, setCompleting] = useState(false);
    const width = full ? 'w-full' : '';

    function advance(action: 'accept' | 'start') {
        router.patch(
            `/electrician/requests/${r.id}/${action}`,
            {},
            { preserveScroll: true, onSuccess: () => router.flushAll() },
        );
    }

    if (r.status === 'assigned') {
        return (
            <button
                onClick={() => advance('accept')}
                className={`${buttonClass} ${width}`}
            >
                Accept job
            </button>
        );
    }

    if (r.status === 'accepted') {
        return (
            <button
                onClick={() => advance('start')}
                className={`${buttonClass} ${width}`}
            >
                Start work
            </button>
        );
    }

    if (r.status === 'in_progress') {
        return (
            <>
                <button
                    onClick={() => setCompleting(true)}
                    className={`${buttonClass} ${width}`}
                >
                    Complete job
                </button>
                <CompleteJobDialog
                    open={completing}
                    onOpenChange={setCompleting}
                    requestId={r.id}
                    subtitle={`${r.household}, meter ${r.meter_no}`}
                />
            </>
        );
    }

    return null;
}

export default function Index({ requests }: { requests: Paginated<Req> }) {
    return (
        <>
            <Head title="My Assigned Requests" />
            <div className="p-4 md:p-8">
                <h1 className="mb-4 text-2xl font-semibold tracking-tight">
                    My Assigned Requests
                </h1>

                <ListToolbar
                    options={[
                        'assigned',
                        'accepted',
                        'in_progress',
                        'resolved',
                    ]}
                    placeholder="Search household, meter or issue..."
                />

                <div className="space-y-3 md:hidden">
                    {requests.data.length === 0 && (
                        <p className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                            No requests found.
                        </p>
                    )}
                    {requests.data.map((r) => (
                        <div
                            key={r.id}
                            className="rounded-xl border bg-card p-4 shadow-xs"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <p className="font-semibold">{r.household}</p>
                                <StatusBadge status={r.status} />
                            </div>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {r.address} · Meter {r.meter_no}
                            </p>
                            {r.phone_no && (
                                <a
                                    href={`tel:${r.phone_no}`}
                                    className="mt-1 inline-block text-sm font-medium text-primary underline underline-offset-4"
                                >
                                    {r.phone_no}
                                </a>
                            )}
                            <p className="mt-3 text-sm">
                                {r.issue_description}
                            </p>
                            {r.scheduled_at && (
                                <p className="mt-2 text-sm font-medium">
                                    Appointment:{' '}
                                    {r.scheduled_at.replace('T', ' ')}
                                </p>
                            )}
                            {r.completion_notes && (
                                <p className="mt-2 rounded-md bg-muted p-2 text-sm">
                                    Notes: {r.completion_notes}
                                </p>
                            )}
                            {r.rating !== null && (
                                <div className="mt-2 flex flex-wrap items-center gap-2 text-sm">
                                    <StarRating value={r.rating} size="sm" />
                                    {r.rating_comment && (
                                        <span className="text-muted-foreground">
                                            {r.rating_comment}
                                        </span>
                                    )}
                                </div>
                            )}
                            <p className="mt-2 text-xs text-muted-foreground">
                                Requested {r.requested_date}
                                {r.resolved_date
                                    ? ` · Resolved ${r.resolved_date}`
                                    : ''}
                            </p>
                            <div className="mt-3">
                                <JobActions r={r} full />
                            </div>
                        </div>
                    ))}
                </div>

                <div className="hidden overflow-x-auto rounded-xl border bg-card shadow-xs md:block">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/50">
                            <tr>
                                <th className="p-3 font-medium">Household</th>
                                <th className="p-3 font-medium">Contact</th>
                                <th className="p-3 font-medium">Meter</th>
                                <th className="p-3 font-medium">Issue</th>
                                <th className="p-3 font-medium">Status</th>
                                <th className="p-3 font-medium">Appointment</th>
                                <th className="p-3 font-medium">Requested</th>
                                <th className="p-3 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {requests.data.length === 0 && (
                                <tr>
                                    <td className="p-3" colSpan={8}>
                                        No requests found.
                                    </td>
                                </tr>
                            )}
                            {requests.data.map((r) => (
                                <tr
                                    key={r.id}
                                    className="border-b last:border-0"
                                >
                                    <td className="p-3">{r.household}</td>
                                    <td className="p-3">
                                        {r.address}
                                        <br />
                                        <span className="text-xs text-muted-foreground">
                                            {r.phone_no ?? '-'}
                                        </span>
                                    </td>
                                    <td className="p-3">{r.meter_no}</td>
                                    <td className="p-3">
                                        {r.issue_description}
                                        {r.completion_notes && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                Notes: {r.completion_notes}
                                            </p>
                                        )}
                                        {r.rating !== null && (
                                            <div className="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                                <StarRating
                                                    value={r.rating}
                                                    size="sm"
                                                />
                                                {r.rating_comment && (
                                                    <span className="text-muted-foreground">
                                                        {r.rating_comment}
                                                    </span>
                                                )}
                                            </div>
                                        )}
                                    </td>
                                    <td className="p-3">
                                        <StatusBadge status={r.status} />
                                    </td>
                                    <td className="p-3">
                                        {r.scheduled_at
                                            ? r.scheduled_at.replace('T', ' ')
                                            : '-'}
                                    </td>
                                    <td className="p-3">{r.requested_date}</td>
                                    <td className="p-3 text-right">
                                        <JobActions r={r} />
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
