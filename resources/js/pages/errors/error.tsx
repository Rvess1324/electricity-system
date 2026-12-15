import { Head, Link } from '@inertiajs/react';

const messages: Record<number, { title: string; text: string }> = {
    403: {
        title: 'You do not have access to this page',
        text: 'This page belongs to another type of account. Go back, or log in with the right account.',
    },
    404: {
        title: 'Page not found',
        text: 'The page may have been moved or the address may be wrong.',
    },
    419: {
        title: 'This page expired',
        text: 'Your session ran out. Refresh the page and try again.',
    },
    500: {
        title: 'Something went wrong on our side',
        text: 'The problem has been recorded. Please try again in a moment.',
    },
    503: {
        title: 'We will be back shortly',
        text: 'The system is being updated. Please try again in a few minutes.',
    },
};

export default function ErrorPage({ status }: { status: number }) {
    const message = messages[status] ?? messages[500];

    return (
        <>
            <Head title={`Error ${status}`} />
            <div className="flex min-h-svh flex-col items-center justify-center gap-4 bg-background p-6 text-center text-foreground">
                <p className="text-6xl font-semibold text-primary">{status}</p>
                <h1 className="text-xl font-semibold">{message.title}</h1>
                <p className="max-w-md text-sm text-muted-foreground">
                    {message.text}
                </p>
                <div className="mt-2 flex flex-wrap justify-center gap-3">
                    <button
                        type="button"
                        onClick={() => window.history.back()}
                        className="rounded-md border bg-card px-4 py-2 text-sm hover:bg-accent"
                    >
                        Go back
                    </button>
                    <Link
                        href="/"
                        className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Home
                    </Link>
                </div>
            </div>
        </>
    );
}
