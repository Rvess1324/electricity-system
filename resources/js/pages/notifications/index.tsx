import { Head, router } from '@inertiajs/react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import Pagination, { type Paginated } from '@/components/pagination';
import { cn } from '@/lib/utils';
import type { NotificationItem } from '@/types/ui';

export default function Index({
    notifications,
}: {
    notifications: Paginated<NotificationItem>;
}) {
    const hasUnread = notifications.data.some((n) => !n.read);

    return (
        <>
            <Head title="Notifications" />
            <div className="p-4 md:p-8">
                <PageHeader
                    title="Notifications"
                    description="Updates about your service requests."
                    actions={
                        hasUnread ? (
                            <button
                                type="button"
                                className="rounded-md border bg-card px-3 py-1.5 text-sm hover:bg-accent"
                                onClick={() =>
                                    router.post(
                                        '/notifications/read-all',
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Mark all as read
                            </button>
                        ) : undefined
                    }
                />

                {notifications.data.length === 0 ? (
                    <EmptyState
                        title="No notifications yet"
                        description="You will see updates here when something changes in your requests."
                    />
                ) : (
                    <ul className="space-y-2">
                        {notifications.data.map((n) => (
                            <li key={n.id}>
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.patch(
                                            `/notifications/${n.id}/read`,
                                        )
                                    }
                                    className={cn(
                                        'w-full rounded-xl border bg-card p-4 text-left shadow-xs hover:bg-accent',
                                        !n.read && 'border-sidebar-primary/60',
                                    )}
                                >
                                    <p
                                        className={cn(
                                            'text-sm',
                                            !n.read && 'font-semibold',
                                        )}
                                    >
                                        {n.message}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {n.at}
                                    </p>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination page={notifications} />
            </div>
        </>
    );
}
