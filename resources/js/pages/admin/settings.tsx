import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PageHeader from '@/components/page-header';
import { peso } from '@/lib/currency';

export default function Settings({ rate }: { rate: number }) {
    const form = useForm({ rate: String(rate) });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put('/admin/settings', { preserveScroll: true });
    }

    return (
        <>
            <Head title="Settings" />
            <div className="p-4 md:p-8">
                <PageHeader
                    title="Settings"
                    description="Values used across the whole system."
                />

                <form
                    onSubmit={submit}
                    className="max-w-md space-y-4 rounded-xl border bg-card p-5 shadow-xs"
                >
                    <div>
                        <label className="mb-1 block text-sm font-medium">
                            Electricity rate (pesos per kWh)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0.01"
                            max="100"
                            value={form.data.rate}
                            onChange={(e) =>
                                form.setData('rate', e.target.value)
                            }
                            className="w-full rounded-md border bg-background px-3 py-2"
                        />
                        {form.errors.rate && (
                            <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                {form.errors.rate}
                            </p>
                        )}
                        <p className="mt-2 text-sm text-muted-foreground">
                            Currently {peso(rate)} per kWh. Every estimated cost
                            in the system uses this rate. Copy it from the
                            latest bill of your electric cooperative; rates
                            differ by consumer type and change from month to
                            month, so the costs shown are estimates, not an
                            official bill.
                        </p>
                    </div>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        Save rate
                    </button>
                </form>
            </div>
        </>
    );
}
