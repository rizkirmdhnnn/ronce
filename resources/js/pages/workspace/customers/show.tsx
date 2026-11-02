import { Head, Link, useForm, usePage } from '@inertiajs/react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

export default function CustomerShow({
    customer,
    can,
}: {
    customer: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
        notes: string | null;
        tags: string[];
        linked_account: {
            id: number;
            name: string;
            linked_at: string | null;
        } | null;
        inquiries: Array<{
            id: number;
            reference: string;
            status: string;
            created_at: string;
            service?: { name: string } | null;
        }>;
        bookings: Array<{
            id: number;
            reference: string;
            status: string;
            local_date: string | null;
            agreed_total_minor: number;
        }>;
        jobs: Array<{
            id: number;
            reference: string;
            title: string;
            status: string;
        }>;
        invoices: Array<{
            id: number;
            number: string;
            total_minor: number;
            outstanding_minor: number;
            state: string;
        }>;
    };
    can: { note: boolean; finance: boolean };
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    const form = useForm({
        name: customer.name,
        email: customer.email ?? '',
        phone: customer.phone ?? '',
        notes: customer.notes ?? '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.patch(`${base}/customers/${customer.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={customer.name} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Profil pelanggan"
                    title={customer.name}
                    description={
                        customer.linked_account
                            ? `Tertaut ke akun pelanggan sejak ${formatDateTime(customer.linked_account.linked_at)}`
                            : 'Belum menautkan akun pelanggan. Penautan hanya terjadi lewat verifikasi atau tautan aman.'
                    }
                    actions={
                        <Button asChild variant="outline">
                            <Link href={`${base}/customers`}>Kembali</Link>
                        </Button>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[1.3fr_0.9fr]">
                    <div className="space-y-6">
                        <Panel title="Data kontak">
                            <form
                                onSubmit={submit}
                                className="grid gap-4 p-5 sm:grid-cols-2"
                            >
                                <div className="grid gap-2">
                                    <Label>Nama</Label>
                                    <Input
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label>Email</Label>
                                    <Input
                                        type="email"
                                        value={form.data.email}
                                        onChange={(event) =>
                                            form.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label>Telepon</Label>
                                    <Input
                                        value={form.data.phone}
                                        onChange={(event) =>
                                            form.setData(
                                                'phone',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                {can.note && (
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label>Catatan internal</Label>
                                        <textarea
                                            className="min-h-28 rounded-md border border-input px-3 py-2 text-sm"
                                            value={form.data.notes}
                                            onChange={(event) =>
                                                form.setData(
                                                    'notes',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Hanya terlihat oleh tim workspace ini."
                                        />
                                    </div>
                                )}
                                <div className="sm:col-span-2">
                                    <Button
                                        type="submit"
                                        disabled={form.processing}
                                    >
                                        Simpan
                                    </Button>
                                </div>
                            </form>
                        </Panel>

                        <Panel title="Riwayat permintaan">
                            {customer.inquiries.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada permintaan.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {customer.inquiries.map((inquiry) => (
                                        <Link
                                            key={inquiry.id}
                                            href={`${base}/inquiries/${inquiry.id}`}
                                            className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/40"
                                        >
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {inquiry.reference}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {inquiry.service?.name ??
                                                        '—'}{' '}
                                                    ·{' '}
                                                    {formatDateTime(
                                                        inquiry.created_at,
                                                    )}
                                                </p>
                                            </div>
                                            <StatusBadge
                                                status={inquiry.status}
                                            />
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <Panel title="Booking">
                            {customer.bookings.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada booking.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {customer.bookings.map((booking) => (
                                        <Link
                                            key={booking.id}
                                            href={`${base}/bookings/${booking.id}`}
                                            className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/40"
                                        >
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {booking.reference}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {formatDate(
                                                        booking.local_date,
                                                    )}
                                                </p>
                                            </div>
                                            <div className="text-right">
                                                <p className="text-sm font-medium">
                                                    {formatMoney(
                                                        booking.agreed_total_minor,
                                                    )}
                                                </p>
                                                <StatusBadge
                                                    status={booking.status}
                                                />
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </div>

                    <div className="space-y-6">
                        <Panel title="Pekerjaan">
                            {customer.jobs.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada pekerjaan.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {customer.jobs.map((job) => (
                                        <Link
                                            key={job.id}
                                            href={`${base}/jobs/${job.id}`}
                                            className="block px-5 py-3 hover:bg-muted/40"
                                        >
                                            <p className="text-sm font-medium">
                                                {job.title}
                                            </p>
                                            <div className="mt-1 flex items-center justify-between gap-2">
                                                <p className="text-xs text-muted-foreground">
                                                    {job.reference}
                                                </p>
                                                <StatusBadge
                                                    status={job.status}
                                                />
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </Panel>

                        {can.finance && (
                            <Panel title="Invoice">
                                {customer.invoices.length === 0 ? (
                                    <p className="px-5 py-4 text-sm text-muted-foreground">
                                        Belum ada invoice.
                                    </p>
                                ) : (
                                    <div className="divide-y divide-border/70">
                                        {customer.invoices.map((invoice) => (
                                            <Link
                                                key={invoice.id}
                                                href={`${base}/invoices/${invoice.id}`}
                                                className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/40"
                                            >
                                                <div>
                                                    <p className="text-sm font-medium">
                                                        {invoice.number}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Sisa{' '}
                                                        {formatMoney(
                                                            invoice.outstanding_minor,
                                                        )}
                                                    </p>
                                                </div>
                                                <StatusBadge
                                                    status={invoice.state}
                                                />
                                            </Link>
                                        ))}
                                    </div>
                                )}
                            </Panel>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
