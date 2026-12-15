// Components
import { Form, Head, router } from '@inertiajs/react';
import { useEffect } from 'react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    // Once the link in the email is clicked (in any tab or device), this page
    // is asked again; the server then redirects a verified user to the dashboard.
    useEffect(() => {
        const check = () => {
            if (document.visibilityState === 'visible') {
                router.reload();
            }
        };

        const timer = window.setInterval(check, 4000);
        window.addEventListener('focus', check);

        return () => {
            window.clearInterval(timer);
            window.removeEventListener('focus', check);
        };
    }, []);

    return (
        <>
            <Head title="Email verification" />

            {status === 'verification-link-sent' && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    A new verification link has been sent to the email address
                    you provided during registration.
                </div>
            )}

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button disabled={processing} variant="secondary">
                            {processing && <Spinner />}
                            Resend verification email
                        </Button>

                        <p className="text-xs text-muted-foreground">
                            This page continues by itself after you click the
                            link in your email.
                        </p>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm"
                        >
                            Log out
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Email verification',
    description:
        'Please verify your email address by clicking on the link we just emailed to you.',
};
