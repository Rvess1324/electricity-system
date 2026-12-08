import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    requestId: number;
    subtitle: string;
};

export default function CompleteJobDialog({
    open,
    onOpenChange,
    requestId,
    subtitle,
}: Props) {
    const form = useForm({ completion_notes: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.patch(`/electrician/requests/${requestId}/resolve`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
                router.flushAll();
            },
        });
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Complete this job</DialogTitle>
                        <DialogDescription>
                            {subtitle}. Describe what was found and what you
                            did. The household will be able to read this.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <textarea
                            rows={5}
                            value={form.data.completion_notes}
                            onChange={(e) =>
                                form.setData('completion_notes', e.target.value)
                            }
                            placeholder="Work done, parts replaced, recommendations..."
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                        {form.errors.completion_notes && (
                            <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                {form.errors.completion_notes}
                            </p>
                        )}
                    </div>

                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Mark as completed
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
