import { Head, Link, router, useForm } from '@inertiajs/react';
import StarRating from '@/components/star-rating';
import StatusBadge from '@/components/status-badge';
import { useConfirm } from '@/hooks/use-confirm';

type Event = {
    id: number;
    status: string;
    note: string | null;
    by: string | null;
    at: string;
};

type Props = {
    request: {
        id: number;
        meter_no: string;
        issue_description: string;
        status: string;
        requested_date: string;
        resolved_date: string | null;
        scheduled_at: string | null;
        completion_notes: string | null;
        cancel_reason: string | null;
        electrician: string | null;
        specialization: string | null;
        can_cancel: boolean;
        can_rate: boolean;
        rating: { rating: number; comment: string | null } | null;
        events: Event[];
    };
};

export default function Show({ request: r }: Props) {
    const { ask, dialog } = useConfirm();
    const ratingForm = useForm({ rating: 0, comment: '' });

    function cancel() {
        ask({
            title: 'Cancel service request',
            description: `Cancel the request for meter ${r.meter_no}?`,
            confirmLabel: 'Cancel request',
            cancelLabel: 'Keep request',
            destructive: true,
            onConfirm: () => {
                router.delete(`/household/requests/${r.id}`, {
                    onSuccess: () => router.flushAll(),
                });
            },
        });
    }

    return (
        <>
            <Head title={`Request #${r.id}`} />
            {dialog}
            <div className="space-y-6 p-4 md:p-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Service request #{r.id}
                        </h1>
                        <Link
                            href="/household/requests"
                            className="text-sm text-muted-foreground underline"
                        >
                            Back to my requests
                        </Link>
                    </div>
                    <div className="flex items-center gap-3">
                        <StatusBadge status={r.status} />
                        {r.can_cancel && (
                            <button
                                onClick={cancel}
                                className="text-sm text-red-600 underline dark:text-red-400"
                            >
                                Cancel request
                            </button>
                        )}
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="rounded-xl border bg-card p-4 shadow-xs">
                        <p className="text-sm text-muted-foreground">
                            Problem reported
                        </p>
                        <p className="mt-1">{r.issue_description}</p>
                        <p className="mt-3 text-sm text-muted-foreground">
                            Meter {r.meter_no} · Requested {r.requested_date}
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-4 shadow-xs">
                        <p className="text-sm text-muted-foreground">
                            Electrician and appointment
                        </p>
                        {r.electrician ? (
                            <>
                                <p className="mt-1 font-medium">
                                    {r.electrician}
                                </p>
                                {r.specialization && (
                                    <p className="text-sm text-muted-foreground">
                                        {r.specialization}
                                    </p>
                                )}
                            </>
                        ) : (
                            <p className="mt-1">Not assigned yet.</p>
                        )}
                        <p className="mt-3 text-sm">
                            {r.scheduled_at
                                ? `Appointment: ${r.scheduled_at}`
                                : 'No appointment time set yet.'}
                        </p>
                    </div>
                </div>

                {r.completion_notes && (
                    <div className="rounded-xl border bg-card p-4 shadow-xs">
                        <p className="text-sm text-muted-foreground">
                            Work report
                            {r.resolved_date ? ` (${r.resolved_date})` : ''}
                        </p>
                        <p className="mt-1">{r.completion_notes}</p>
                    </div>
                )}

                {r.status === 'cancelled' && r.cancel_reason && (
                    <p className="rounded-xl border bg-muted/50 p-4 text-sm">
                        Cancelled: {r.cancel_reason}
                    </p>
                )}

                {r.can_rate && (
                    <div className="rounded-xl border bg-card p-4 shadow-xs">
                        <h2 className="text-lg font-semibold">
                            How was the service?
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Your rating helps other households and the
                            administrators. You can rate this job once.
                        </p>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                ratingForm.post(
                                    `/household/requests/${r.id}/rating`,
                                    { preserveScroll: true },
                                );
                            }}
                            className="mt-3 space-y-3"
                        >
                            <StarRating
                                value={ratingForm.data.rating}
                                onChange={(n) =>
                                    ratingForm.setData('rating', n)
                                }
                            />
                            {ratingForm.errors.rating && (
                                <p className="text-sm text-red-600 dark:text-red-400">
                                    {ratingForm.errors.rating}
                                </p>
                            )}
                            <textarea
                                rows={3}
                                value={ratingForm.data.comment}
                                onChange={(e) =>
                                    ratingForm.setData(
                                        'comment',
                                        e.target.value,
                                    )
                                }
                                placeholder="Optional comment"
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />
                            {ratingForm.errors.comment && (
                                <p className="text-sm text-red-600 dark:text-red-400">
                                    {ratingForm.errors.comment}
                                </p>
                            )}
                            <button
                                type="submit"
                                disabled={
                                    ratingForm.processing ||
                                    ratingForm.data.rating === 0
                                }
                                className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                            >
                                Submit rating
                            </button>
                        </form>
                    </div>
                )}

                {r.rating && (
                    <div className="rounded-xl border bg-card p-4 shadow-xs">
                        <p className="text-sm text-muted-foreground">
                            Your rating
                        </p>
                        <div className="mt-1">
                            <StarRating value={r.rating.rating} />
                        </div>
                        {r.rating.comment && (
                            <p className="mt-2 text-sm">{r.rating.comment}</p>
                        )}
                    </div>
                )}

                <section>
                    <h2 className="mb-3 text-lg font-semibold">Progress</h2>
                    <ol className="space-y-3 border-l pl-5">
                        {r.events.map((e) => (
                            <li key={e.id} className="relative">
                                <span className="absolute top-1.5 -left-[1.6rem] size-2.5 rounded-full bg-sidebar-primary" />
                                <div className="flex flex-wrap items-center gap-2">
                                    <StatusBadge status={e.status} />
                                    <span className="text-xs text-muted-foreground">
                                        {e.at}
                                        {e.by ? ` · ${e.by}` : ''}
                                    </span>
                                </div>
                                {e.note && (
                                    <p className="mt-1 text-sm">{e.note}</p>
                                )}
                            </li>
                        ))}
                        {r.events.length === 0 && (
                            <li className="text-sm text-muted-foreground">
                                No updates yet.
                            </li>
                        )}
                    </ol>
                </section>
            </div>
        </>
    );
}
