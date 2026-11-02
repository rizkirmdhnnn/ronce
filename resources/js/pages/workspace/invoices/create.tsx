import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney, todayISO } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

type Customer = { id: number; name: string; email: string | null };
type BookingOption = {
    id: number;
    reference: string;
    customer_id: number;
    customer_name: string | null;
    service: string | null;
    agreed_total_minor: number;
};
type JobOption = {
    id: number;
    reference: string;
    customer_id: number;
    customer_name: string | null;
    title: string;
};

export default function InvoiceCreate({
    customers,
    bookings,
    jobs,
    selectedBooking,
    selectedJob,
    currency,
}: {
    customers: Customer[];
    bookings: BookingOption[];
    jobs: JobOption[];
    selectedBooking: number | null;
    selectedJob: number | null;
    currency: string;
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;
    const defaultDue = new Date(Date.now() + 7 * 86400000)
        .toISOString()
        .slice(0, 10);

    const initialBooking = bookings.find((item) => item.id === selectedBooking);

    const form = useForm({
        workspace_customer_id: String(initialBooking?.customer_id ?? ''),
        booking_id: selectedBooking ? String(selectedBooking) : '',
        job_id: selectedJob ? String(selectedJob) : '',
        due_date: defaultDue,
        notes: '',
        discount_minor: 0,
        items: [
            {
                description: initialBooking?.service ?? 'Layanan',
                quantity: 1,
                unit_price_minor: initialBooking?.agreed_total_minor ?? 0,
            },
        ],
        schedules: [] as Array<{
            label: string;
            amount_minor: number;
            due_date: string;
        }>,
    });

    const selectBooking = (value: string) => {
        form.setData('booking_id', value);
        form.setData('job_id', '');
        const booking = bookings.find((item) => String(item.id) === value);

        if (booking) {
            form.setData('workspace_customer_id', String(booking.customer_id));
            form.setData('items', [
                {
                    description: booking.service ?? 'Layanan',
                    quantity: 1,
                    unit_price_minor: booking.agreed_total_minor,
                },
            ]);
        }
    };

    const selectJob = (value: string) => {
        form.setData('job_id', value);
        form.setData('booking_id', '');
        const job = jobs.find((item) => String(item.id) === value);

        if (job) {
            form.setData('workspace_customer_id', String(job.customer_id));
        }
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post(`${base}/invoices`, { preserveScroll: true });
    };

    const total =
        form.data.items.reduce(
            (sum, item) => sum + item.quantity * item.unit_price_minor,
            0,
        ) - form.data.discount_minor;

    return (
        <>
            <Head title="Buat invoice" />
            <div className="mx-auto w-full max-w-4xl p-4 sm:p-6">
                <PageHeader
                    eyebrow="Keuangan"
                    title="Buat invoice"
                    description="Invoice dibuat sebagai draf. Periksa jadwal pembayaran sebelum menerbitkan."
                    actions={
                        <Button asChild variant="outline">
                            <Link href={`${base}/invoices`}>Batal</Link>
                        </Button>
                    }
                />

                <form onSubmit={submit} className="mt-6 space-y-6">
                    <div className="rounded-xl border border-border bg-white p-5 shadow-sm">
                        <h2 className="text-sm font-semibold">
                            Sumber & pelanggan
                        </h2>
                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Pelanggan</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.workspace_customer_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'workspace_customer_id',
                                            event.target.value,
                                        )
                                    }
                                    required
                                >
                                    <option value="">Pilih pelanggan</option>
                                    {customers.map((customer) => (
                                        <option
                                            key={customer.id}
                                            value={customer.id}
                                        >
                                            {customer.name}
                                            {customer.email
                                                ? ` · ${customer.email}`
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Booking terkait</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.booking_id}
                                    onChange={(event) =>
                                        selectBooking(event.target.value)
                                    }
                                >
                                    <option value="">Tanpa booking</option>
                                    {bookings.map((booking) => (
                                        <option
                                            key={booking.id}
                                            value={booking.id}
                                        >
                                            {booking.reference} ·{' '}
                                            {booking.customer_name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Pekerjaan terkait</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.job_id}
                                    onChange={(event) =>
                                        selectJob(event.target.value)
                                    }
                                >
                                    <option value="">Tanpa pekerjaan</option>
                                    {jobs.map((job) => (
                                        <option key={job.id} value={job.id}>
                                            {job.reference} · {job.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Jatuh tempo</Label>
                                <Input
                                    type="date"
                                    min={todayISO()}
                                    value={form.data.due_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'due_date',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-xl border border-border bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-semibold">
                                Baris invoice
                            </h2>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    form.setData('items', [
                                        ...form.data.items,
                                        {
                                            description: '',
                                            quantity: 1,
                                            unit_price_minor: 0,
                                        },
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Tambah
                            </Button>
                        </div>

                        <div className="mt-4 space-y-3">
                            {form.data.items.map((item, index) => (
                                <div
                                    key={index}
                                    className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_80px_150px_36px]"
                                >
                                    <Input
                                        value={item.description}
                                        placeholder="Deskripsi"
                                        onChange={(event) =>
                                            form.setData(
                                                'items',
                                                form.data.items.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  description:
                                                                      event
                                                                          .target
                                                                          .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min={1}
                                        value={item.quantity}
                                        onChange={(event) =>
                                            form.setData(
                                                'items',
                                                form.data.items.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  quantity:
                                                                      Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min={0}
                                        step={1000}
                                        value={item.unit_price_minor}
                                        onChange={(event) =>
                                            form.setData(
                                                'items',
                                                form.data.items.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  unit_price_minor:
                                                                      Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        disabled={form.data.items.length === 1}
                                        onClick={() =>
                                            form.setData(
                                                'items',
                                                form.data.items.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </div>
                            ))}
                        </div>

                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Diskon (Rp)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.discount_minor}
                                    onChange={(event) =>
                                        form.setData(
                                            'discount_minor',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                            </div>
                            <div className="flex items-end justify-end">
                                <div className="rounded-lg bg-muted px-4 py-3 text-right">
                                    <p className="text-xs text-muted-foreground">
                                        Total
                                    </p>
                                    <p className="text-lg font-semibold">
                                        {formatMoney(total, currency)}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="rounded-xl border border-border bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-sm font-semibold">
                                    Jadwal pembayaran
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    Opsional. Jika kosong, pelunasan penuh
                                    dibuat saat invoice diterbitkan.
                                </p>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    form.setData('schedules', [
                                        ...form.data.schedules,
                                        {
                                            label:
                                                form.data.schedules.length === 0
                                                    ? 'Deposit'
                                                    : 'Termin',
                                            amount_minor: 0,
                                            due_date: form.data.due_date,
                                        },
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Jadwal
                            </Button>
                        </div>

                        {form.data.schedules.length > 0 && (
                            <div className="mt-4 space-y-3">
                                {form.data.schedules.map((schedule, index) => (
                                    <div
                                        key={index}
                                        className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_150px_150px_36px]"
                                    >
                                        <Input
                                            value={schedule.label}
                                            onChange={(event) =>
                                                form.setData(
                                                    'schedules',
                                                    form.data.schedules.map(
                                                        (current, i) =>
                                                            i === index
                                                                ? {
                                                                      ...current,
                                                                      label: event
                                                                          .target
                                                                          .value,
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                        />
                                        <Input
                                            type="number"
                                            min={0}
                                            step={1000}
                                            value={schedule.amount_minor}
                                            onChange={(event) =>
                                                form.setData(
                                                    'schedules',
                                                    form.data.schedules.map(
                                                        (current, i) =>
                                                            i === index
                                                                ? {
                                                                      ...current,
                                                                      amount_minor:
                                                                          Number(
                                                                              event
                                                                                  .target
                                                                                  .value,
                                                                          ),
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                        />
                                        <Input
                                            type="date"
                                            value={schedule.due_date}
                                            onChange={(event) =>
                                                form.setData(
                                                    'schedules',
                                                    form.data.schedules.map(
                                                        (current, i) =>
                                                            i === index
                                                                ? {
                                                                      ...current,
                                                                      due_date:
                                                                          event
                                                                              .target
                                                                              .value,
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                        />
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            onClick={() =>
                                                form.setData(
                                                    'schedules',
                                                    form.data.schedules.filter(
                                                        (_, i) => i !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="rounded-xl border border-border bg-white p-5 shadow-sm">
                        <Label>Catatan invoice</Label>
                        <textarea
                            className="mt-2 min-h-20 w-full rounded-md border border-input px-3 py-2 text-sm"
                            value={form.data.notes}
                            onChange={(event) =>
                                form.setData('notes', event.target.value)
                            }
                        />
                    </div>

                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="w-full sm:w-auto"
                    >
                        Simpan draf invoice
                    </Button>
                </form>
            </div>
        </>
    );
}

InvoiceCreate.layout = {
    breadcrumbs: [{ title: 'Invoice', href: '/invoices' }],
};
