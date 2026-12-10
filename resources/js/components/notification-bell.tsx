import { Link, router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useEffect } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

export function NotificationBell() {
    const { notifications } = usePage().props;
    const signedIn = notifications !== null && notifications !== undefined;

    // Look for new notices every 15 seconds while this tab is visible.
    useEffect(() => {
        if (!signedIn) {
            return;
        }

        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                router.reload({ only: ['notifications'] });
            }
        }, 15000);

        return () => window.clearInterval(timer);
    }, [signedIn]);

    if (!notifications) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative"
                    aria-label={`Notifications, ${notifications.unread} unread`}
                >
                    <Bell className="size-5" />
                    {notifications.unread > 0 && (
                        <span className="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-sidebar-primary px-1 text-[10px] font-semibold text-sidebar-primary-foreground">
                            {notifications.unread > 9
                                ? '9+'
                                : notifications.unread}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuLabel className="flex items-center justify-between">
                    <span>Notifications</span>
                    {notifications.unread > 0 && (
                        <button
                            type="button"
                            className="text-xs font-normal text-primary underline underline-offset-2"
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
                    )}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {notifications.recent.length === 0 && (
                    <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                        Nothing new yet.
                    </p>
                )}
                {notifications.recent.map((n) => (
                    <DropdownMenuItem
                        key={n.id}
                        className="flex cursor-pointer flex-col items-start gap-0.5"
                        onSelect={() =>
                            router.patch(`/notifications/${n.id}/read`)
                        }
                    >
                        <span
                            className={cn(
                                'text-sm',
                                !n.read && 'font-semibold',
                            )}
                        >
                            {!n.read && (
                                <span className="mr-1.5 inline-block size-2 rounded-full bg-sidebar-primary align-middle" />
                            )}
                            {n.message}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {n.at}
                        </span>
                    </DropdownMenuItem>
                ))}
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link
                        href="/notifications"
                        className="w-full cursor-pointer justify-center text-sm"
                    >
                        View all notifications
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
