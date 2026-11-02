import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { BriefcaseBusiness, ReceiptText } from 'lucide-react';
import { useState } from 'react';

import { PageHeader } from '@/components/page-header';
import AlertError from '@/components/alert-error';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatDate,
    formatDateTime,
    formatMoney,
    todayISO,
} from '@/lib/format';
import { usePageErrors } from '@/hooks/use-page-errors';
import type { CurrentWorkspace } from '@/types';

export default function BookingShow({
    booking,
}: {
    booking: {
        id: number;
        reference: string;
        status: string;
        booking_model: string;
        timezone: string;
        local_date: string | null;
        local_end_date: string | null;
        local_start_time: string | null;
        local_end_time: string | null;
        location: string | null;
        notes: string | null;
        internal_notes: string | null;
        agreed_total_minor: number;
        currency: string;
        confirmed_at: string | null;
        cancelled_at: string | null;
        cancel_reason: string | null;
        service_snapshot: Record<string, unknown>;
        customer?: {
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
        } | null;
        inquiry?: {
            id: number;
            reference: string;
            booker_name: string;
            booker_email: string | null;
            booker_phone: string | null;
        } | null;
        quotation?: {
            id: number;
            reference: string;
            total_minor: number;
        } | null;
        job?: {
            id: number;
            reference: string;
            status: string;
        } | null;
        invoices?: Array<{
            id: number;
            number: string;
            total_minor: number;
            paid_minor: number;
            outstanding_minor: number;
            payment_state: string;
            due_date: string | null;
        }>;
        activity_logs?: Array<{
            id: number;
            action: string;
            actor_name: string | null;
            created_at: string;
        }>;
    };
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const can = (capability: string) =>
        permissions.includes('*') || permissions.includes(capability);
    const pageErrors = usePageErrors();

    const [showReschedule, setShowReschedule] = useState(false);
    const rescheduleForm = useForm({
        local_date: booking.local_date ?? todayISO(),
        local_end_date: booking.local_end_date ?? '',
        local_start_time: booking.local_start_time ?? '',
        local_end_time: booking.local_end_time ?? '',
        reason: '',
    });

    const snapshot = booking.service_snapshot ?? {};
    const serviceName =
        typeof snapshot.name === 'string' ? snapshot.name : 'Layanan';
    const terminal = ['CANCELLED', 'REJECTED', 'COMPLETED'].includes(
        booking.status,
    );

    const confirmBooking = () => {
        if (
            !confirm(
                'Konfirmasi booking ini? Sistem akan memeriksa benturan jadwal.',
            )
        ) {
            return;
        }
        router.post(
            `${base}/bookings/${booking.id}/confirm`,
            {},
            { preserveScroll: true },
        );
    };

    const createJob = () => {
        if (!confirm('Buat pekerjaan dari booking terkonfirmasi ini?')) return;
        router.post(
            `${base}/jobs`,
            { booking_id: booking.id },
            { preserveScroll: true },
        );
    };

    const cancelBooking = () => {
        const reason = window.prompt('Alasan pembatalan (wajib):');
        if (!reason) return;
        router.post(
            `${base}/bookings/${booking.id}/cancel`,
            { reason },
            { preserveScroll: true },
        );
    };

    const rejectBooking = () => {
        const reason = window.prompt('Alasan penolakan (wajib):');
        if (!reason) return;
        router.post(
            `${base}/bookings/${booking.id}/reject`,
            { reason },
            { preserveScroll: true },
        );
    };

    const submitReschedule = (event: React.FormEvent) => {
        event.preventDefault();
        rescheduleForm.post(`${base}/bookings/${booking.id}/reschedule`, {
            preserveScroll: true,
            onSuccess: () => setShowReschedule(false),
        });
    };

    return (
        <>
            <Head title={booking.reference} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Booking"
                    title={booking.reference}
                    description={`${serviceName} · ${booking.booking_model.replaceAll('_', ' ')}`}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={`${base}/bookings`}>Kembali</Link>
                            </Button>
                            {booking.status !== 'CONFIRMED' &&
                                booking.status !== 'COMPLETED' &&
                                !terminal &&
                                can('booking.confirm') && (
                                    <Button onClick={confirmBooking}>
                                        Konfirmasi
                                    </Button>
                                )}
                            {booking.status === 'CONFIRMED' &&
                                !booking.job &&
                                can('job.manage') && (
                                    <Button onClick={createJob}>
                                        <BriefcaseBusiness className="size-4" />
                                        Buat pekerjaan
                                    </Button>
                                )}
                            {can('invoice.manage') &&
                                booking.status === 'CONFIRMED' && (
                                    <Button asChild variant="outline">
                                        <Link
                                            href={`${base}/invoices/create?booking=${booking.id}`}
                                        >
                                            <ReceiptText className="size-4" />
                                            Buat invoice
                                        </Link>
                                    </Button>
                                )}
                        </>
                    }
                />
                {pageErrors.length > 0 && (
                    <AlertError
                        errors={pageErrors}
                        title="Tindakan tidak dapat diproses"
                    />
                )}
                <div className="grid gap-6 lg:grid-cols-[1.4fr_0.8fr]">
                    <div className="space-y-6">
                        <Panel title="Detail reservasi">
                            <div className="grid gap-5 p-5 sm:grid-cols-2">
                                <Field label="Status">
                                    <StatusBadge status={booking.status} />
                                </Field>
                                <Field label="Total disepakati">
                                    {formatMoney(
                                        booking.agreed_total_minor,
                                        booking.currency,
                                    )}
                                </Field>
                                <Field label="Tanggal">
                                    {formatDate(booking.local_date)}
                                    {booking.local_end_date &&
                                    booking.local_end_date !==
                                        booking.local_date
                                        ? ` – ${formatDate(booking.local_end_date)}`
                                        : ''}
                                </Field>
                                <Field label="Waktu">
                                    {booking.local_start_time ?? '—'}
                                    {booking.local_end_time
                                        ? ` – ${booking.local_end_time}`
                                        : ''}{' '}
                                    <span className="text-xs text-muted-foreground">
                                        ({booking.timezone})
                                    </span>
                                </Field>
                                <Field label="Lokasi">
                                    {booking.location ?? '—'}
                                </Field>
                                <Field label="Dikonfirmasi">
                                    {formatDateTime(booking.confirmed_at)}
                                </Field>
                            </div>
                            {booking.cancel_reason && (
                                <div className="border-t border-border/70 bg-red-50/50 px-5 py-4 text-sm">
                                    <p className="font-medium text-red-800">
                                        Alasan pembatalan/penolakan
                                    </p>
                                    <p className="mt-1 text-red-700">
                                        {booking.cancel_reason}
                                    </p>
                                </div>
                            )}
                        </Panel>

                        <Panel
                            title="Jadwal ulang"
                            actions={
                                !terminal && can('booking.update') ? (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setShowReschedule((value) => !value)
                                        }
                                    >
                                        {showReschedule
                                            ? 'Tutup'
                                            : 'Jadwal ulang'}
                                    </Button>
                                ) : undefined
                            }
                        >
                            {showReschedule ? (
                                <form
                                    onSubmit={submitReschedule}
                                    className="grid gap-4 p-5 sm:grid-cols-3"
                                >
                                    <div className="grid gap-2">
                                        <Label>Tanggal baru</Label>
                                        <Input
                                            type="date"
                                            value={
                                                rescheduleForm.data.local_date
                                            }
                                            min={todayISO()}
                                            onChange={(event) =>
                                                rescheduleForm.setData(
                                                    'local_date',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    {booking.booking_model === 'EVENT_DATE' && (
                                        <div className="grid gap-2">
                                            <Label>
                                                Tanggal selesai (opsional)
                                            </Label>
                                            <Input
                                                type="date"
                                                value={
                                                    rescheduleForm.data
                                                        .local_end_date
                                                }
                                                min={
                                                    rescheduleForm.data
                                                        .local_date
                                                }
                                                onChange={(event) =>
                                                    rescheduleForm.setData(
                                                        'local_end_date',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    )}
                                    <div className="grid gap-2">
                                        <Label>Mulai</Label>
                                        <Input
                                            type="time"
                                            value={
                                                rescheduleForm.data
                                                    .local_start_time
                                            }
                                            onChange={(event) =>
                                                rescheduleForm.setData(
                                                    'local_start_time',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Selesai</Label>
                                        <Input
                                            type="time"
                                            value={
                                                rescheduleForm.data
                                                    .local_end_time
                                            }
                                            onChange={(event) =>
                                                rescheduleForm.setData(
                                                    'local_end_time',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-3">
                                        <Label>Alasan perubahan</Label>
                                        <Input
                                            value={rescheduleForm.data.reason}
                                            onChange={(event) =>
                                                rescheduleForm.setData(
                                                    'reason',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Alasan wajib dicatat pada linimasa"
                                        />
                                    </div>
                                    <div className="sm:col-span-3">
                                        <Button
                                            type="submit"
                                            disabled={rescheduleForm.processing}
                                        >
                                            Simpan jadwal baru
                                        </Button>
                                    </div>
                                </form>
                            ) : (
                                <p className="px-5 py-6 text-sm text-muted-foreground">
                                    Perubahan jadwal mencatat nilai lama, nilai
                                    baru, aktor, dan alasan. Sistem memeriksa
                                    benturan jadwal kembali.
                                </p>
                            )}
                        </Panel>

                        <Panel title="Linimasa">
                            {(booking.activity_logs ?? []).length === 0 ? (
                                <p className="px-5 py-6 text-sm text-muted-foreground">
                                    Belum ada aktivitas.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border/70">
                                    {booking.activity_logs?.map((activity) => (
                                        <li
                                            key={activity.id}
                                            className="px-5 py-3"
                                        >
                                            <p className="text-sm">
                                                {activity.action
                                                    .replaceAll('.', ' · ')
                                                    .replaceAll('_', ' ')}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {activity.actor_name ??
                                                    'Sistem'}{' '}
                                                ·{' '}
                                                {formatDateTime(
                                                    activity.created_at,
                                                )}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>
                    </div>

                    <div className="space-y-6">
                        <Panel title="Pelanggan">
                            <div className="space-y-3 p-5 text-sm">
                                <p className="font-medium">
                                    {booking.customer?.name ?? '—'}
                                </p>
                                <p className="text-muted-foreground">
                                    {booking.customer?.email ?? '—'}
                                </p>
                                <p className="text-muted-foreground">
                                    {booking.customer?.phone ?? '—'}
                                </p>
                                {booking.inquiry && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/inquiries/${booking.inquiry.id}`}
                                        >
                                            Permintaan{' '}
                                            {booking.inquiry.reference}
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </Panel>

                        <Panel title="Pekerjaan">
                            {booking.job ? (
                                <div className="space-y-3 p-5 text-sm">
                                    <p className="font-medium">
                                        {booking.job.reference}
                                    </p>
                                    <StatusBadge status={booking.job.status} />
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/jobs/${booking.job.id}`}
                                        >
                                            Buka pekerjaan
                                        </Link>
                                    </Button>
                                </div>
                            ) : (
                                <div className="p-5 text-sm text-muted-foreground">
                                    Belum ada pekerjaan. Konfirmasi booking
                                    terlebih dahulu, lalu buat pekerjaan.
                                </div>
                            )}
                        </Panel>

                        <Panel title="Invoice">
                            {(booking.invoices?.length ?? 0) === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada invoice.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {booking.invoices?.map((invoice) => (
                                        <Link
                                            key={invoice.id}
                                            href={`${base}/invoices/${invoice.id}`}
                                            className="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-muted/40"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {invoice.number}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Jatuh tempo{' '}
                                                    {formatDate(
                                                        invoice.due_date,
                                                    )}
                                                </p>
                                            </div>
                                            <div className="text-right">
                                                <p className="font-semibold">
                                                    {formatMoney(
                                                        invoice.total_minor,
                                                    )}
                                                </p>
                                                <StatusBadge
                                                    status={
                                                        invoice.payment_state
                                                    }
                                                />
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </Panel>

                        {!terminal && (
                            <Panel title="Aksi lain">
                                <div className="flex flex-col gap-2 p-5">
                                    {can('booking.cancel') && (
                                        <Button
                                            variant="outline"
                                            className="justify-start"
                                            onClick={cancelBooking}
                                        >
                                            Batalkan booking
                                        </Button>
                                    )}
                                    {can('booking.update') &&
                                        booking.status === 'PENDING_REVIEW' && (
                                            <Button
                                                variant="ghost"
                                                className="justify-start text-red-600"
                                                onClick={rejectBooking}
                                            >
                                                Tolak permintaan
                                            </Button>
                                        )}
                                </div>
                            </Panel>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function Field({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </p>
            <div className="mt-1 text-sm">{children}</div>
        </div>
    );
}
