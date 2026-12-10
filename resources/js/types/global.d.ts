import type { Auth } from '@/types/auth';
import type { Team } from '@/types/teams';
import type { NotificationItem } from '@/types/ui';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            electricianStatus: string | null;
            notifications: {
                unread: number;
                recent: NotificationItem[];
            } | null;
            currentTeam: Team | null;
            teams: Team[];
            [key: string]: unknown;
        };
    }
}
