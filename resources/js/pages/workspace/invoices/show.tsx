import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import AlertError from '@/components/alert-error';
import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney, todayISO } from '@/lib/format';
import { usePageErrors } from '@/hooks/use-page-errors';
import type { CurrentWorkspace } from '@/types';

export default function InvoiceShow({
    invoice,
    state,
    can,
}: {
    invoice: {
        id: number;
        number: string;
        document_status: string;
        currency: string;
        subtotal_minor: number;
        discount_minor: number;
        total_minor: number;
        paid_minor: number;
        outstanding_minor: number;
        issue_date: string | null;
        due_date: string | null;
        notes: string | null;
        created_at: string;
        customer?: { id: number; name: string; email: string | null } | null;
        booking?: { id: number; reference: string } | null;
        job?: { id: number; reference: string; title: string } | null;
        items: Array<{
            id: number;
            description: string;
            quantity: number;
            unit_price_minor: number;
            total_minor: number;
        }>;
        schedules: Array<{
            id: number;
            label: string;
            amount_minor: number;
            due_date: string;
        }>;
        payments: Array<{
            id: number;
            reference: string;
            amount_minor: number;
            method: string;
            status: string;
            received_at: string;
            provider_reference: string | null;
            notes: string | null;
            verified_at: string | null;
            rejection_reason: string | null;
            refunds?: Array<{ amount_minor: number }>;
        }>;
    };
    state: {
        value: string;
        label: string;
        paid_minor: number;
        outstanding_minor: number;
    };
    can: {
        issue: boolean;
        void: boolean;
        record_payment: boolean;
        verify_payment: boolean;
    };
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;
    const pageErrors = usePageErrors();
    const isDraft = invoice.document_status === 'DRAFT';
    const isIssued = invoice.document_status === 'ISSUED';

    const scheduleForm = useForm({
        label: '',
        amount_minor: 0,
        due_date: invoice.due_date ?? todayISO(),
    });

    const paymentForm = useForm({
        amount_minor: invoice.outstanding_minor || invoice.total_minor,
        method: 'BANK_TRANSFER',
        received_at: todayISO(),
        provider_reference: '',
        proof_url: '',
        notes: '',
    });

    const issue = () => {
        if (
            !confirm(
                'Terbitkan invoice ini? Nomor dan tanggal terbit akan dikunci.',
            )
        )
            return;
        router.post(
            `${base}/invoices/${invoice.id}/issue`,
            {},
            { preserveScroll: true },
        );
    };

    const voidInvoice = () => {
        if (
            !confirm(
                'Batalkan invoice ini? Invoice tanpa pembayaran dapat dibatalkan.',
            )
        )
            return;
        router.post(
            `${base}/invoices/${invoice.id}/void`,
            {},
            { preserveScroll: true },
        );
    };

    const submitSchedule = (event: React.FormEvent) => {
        event.preventDefault();
        scheduleForm.post(`${base}/invoices/${invoice.id}/schedules`, {
            preserveScroll: true,
            onSuccess: () => scheduleForm.reset(),
        });
    };

    const submitPayment = (event: React.FormEvent) => {
        event.preventDefault();
        paymentForm.post(`${base}/invoices/${invoice.id}/payments`, {
            preserveScroll: true,
            onSuccess: () => paymentForm.reset(),
        });
    };

    const verifyPayment = (id: number) =>
        router.post(
            `${base}/payments/${id}/verify`,
            {},
            { preserveScroll: true },
        );

    const rejectPayment = (id: number) => {
        const reason = window.prompt('Alasan penolakan pembayaran:');
        if (!reason) return;
        router.post(
            `${base}/payments/${id}/reject`,
            { reason },
            { preserveScroll: true },
        );
    };

    const refundPayment = (payment: { id: number; amount_minor: number }) => {
        const amount = window.prompt(
            `Jumlah refund (maks ${payment.amount_minor}):`,
            String(payment.amount_minor),
        );
        if (!amount) return;
        const reason = window.prompt('Alasan refund:');
        if (!reason) return;
        router.post(
            `${base}/payments/${payment.id}/refund`,
            { amount_minor: Number(amount), reason },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={invoice.number} />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Invoice"
                    title={invoice.number}
                    description={`${invoice.customer?.name ?? 'Pelanggan'} · jatuh tempo ${formatDate(invoice.due_date)}`}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={`${base}/invoices`}>Kembali</Link>
                            </Button>
                            {isDraft && can.issue && (
                                <Button onClick={issue}>Terbitkan</Button>
                            )}
                            {can.void && invoice.document_status !== 'VOID' && (
                                <Button variant="outline" onClick={voidInvoice}>
                                    Batalkan invoice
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

                <div className="grid gap-6 lg:grid-cols-[1.5fr_0.9fr]">
                    <div className="space-y-6">
                        <Panel title="Rincian">
                            <div className="divide-y divide-border/70">
                                {invoice.items.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex items-start justify-between gap-4 px-5 py-3"
                                    >
                                        <div>
                                            <p className="text-sm font-medium">
                                                {item.description}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {item.quantity} ×{' '}
                                                {formatMoney(
                                                    item.unit_price_minor,
                                                )}
                                            </p>
                                        </div>
                                        <p className="text-sm font-semibold">
                                            {formatMoney(item.total_minor)}
                                        </p>
                                    </div>
                                ))}
                            </div>
                            <div className="space-y-2 border-t border-border/70 p-5 text-sm">
                                <div className="flex justify-between text-muted-foreground">
                                    <span>Subtotal</span>
                                    <span>
                                        {formatMoney(invoice.subtotal_minor)}
                                    </span>
                                </div>
                                <div className="flex justify-between text-muted-foreground">
                                    <span>Diskon</span>
                                    <span>
                                        −{formatMoney(invoice.discount_minor)}
                                    </span>
                                </div>
                                <div className="flex justify-between border-t border-border/70 pt-2 font-semibold">
                                    <span>Total</span>
                                    <span>
                                        {formatMoney(
                                            invoice.total_minor,
                                            invoice.currency,
                                        )}
                                    </span>
                                </div>
                                <div className="flex justify-between text-emerald-700">
                                    <span>Dibayar</span>
                                    <span>{formatMoney(state.paid_minor)}</span>
                                </div>
                                <div className="flex justify-between font-semibold">
                                    <span>Sisa tagihan</span>
                                    <span>
                                        {formatMoney(state.outstanding_minor)}
                                    </span>
                                </div>
                            </div>
                            {invoice.notes && (
                                <p className="border-t border-border/70 px-5 py-4 text-sm whitespace-pre-wrap text-muted-foreground">
                                    {invoice.notes}
                                </p>
                            )}
                        </Panel>

                        <Panel title="Jadwal pembayaran">
                            {invoice.schedules.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada jadwal. Saat diterbitkan, sistem
                                    membuat satu jadwal pelunasan penuh.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {invoice.schedules.map((schedule) => (
                                        <div
                                            key={schedule.id}
                                            className="flex items-center justify-between gap-3 px-5 py-3 text-sm"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {schedule.label}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Jatuh tempo{' '}
                                                    {formatDate(
                                                        schedule.due_date,
                                                    )}
                                                </p>
                                            </div>
                                            <p className="font-semibold">
                                                {formatMoney(
                                                    schedule.amount_minor,
                                                )}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {isDraft && can.issue && (
                                <form
                                    onSubmit={submitSchedule}
                                    className="grid gap-2 border-t border-border/70 p-5 sm:grid-cols-[1fr_150px_150px_auto]"
                                >
                                    <Input
                                        placeholder="Label (mis. Deposit 50%)"
                                        value={scheduleForm.data.label}
                                        onChange={(event) =>
                                            scheduleForm.setData(
                                                'label',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <Input
                                        type="number"
                                        min={1}
                                        step={1000}
                                        value={scheduleForm.data.amount_minor}
                                        onChange={(event) =>
                                            scheduleForm.setData(
                                                'amount_minor',
                                                Number(event.target.value),
                                            )
                                        }
                                        required
                                    />
                                    <Input
                                        type="date"
                                        value={scheduleForm.data.due_date}
                                        onChange={(event) =>
                                            scheduleForm.setData(
                                                'due_date',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <Button
                                        type="submit"
                                        disabled={scheduleForm.processing}
                                    >
                                        <Plus className="size-4" /> Tambah
                                    </Button>
                                </form>
                            )}
                        </Panel>

                        <Panel title="Pembayaran">
                            {invoice.payments.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada pembayaran dicatat.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {invoice.payments.map((payment) => {
                                        const refunded = (
                                            payment.refunds ?? []
                                        ).reduce(
                                            (sum, refund) =>
                                                sum + refund.amount_minor,
                                            0,
                                        );

                                        return (
                                            <div
                                                key={payment.id}
                                                className="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div>
                                                    <p className="text-sm font-medium">
                                                        {payment.reference} ·{' '}
                                                        {formatMoney(
                                                            payment.amount_minor,
                                                        )}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {payment.method.replaceAll(
                                                            '_',
                                                            ' ',
                                                        )}{' '}
                                                        ·{' '}
                                                        {formatDate(
                                                            payment.received_at,
                                                        )}
                                                        {refunded > 0
                                                            ? ` · refund ${formatMoney(refunded)}`
                                                            : ''}
                                                    </p>
                                                    {payment.rejection_reason && (
                                                        <p className="text-xs text-red-600">
                                                            {
                                                                payment.rejection_reason
                                                            }
                                                        </p>
                                                    )}
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <StatusBadge
                                                        status={payment.status}
                                                    />
                                                    {can.verify_payment &&
                                                        payment.status ===
                                                            'PENDING_VERIFICATION' && (
                                                            <>
                                                                <Button
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        verifyPayment(
                                                                            payment.id,
                                                                        )
                                                                    }
                                                                >
                                                                    Verifikasi
                                                                </Button>
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        rejectPayment(
                                                                            payment.id,
                                                                        )
                                                                    }
                                                                >
                                                                    Tolak
                                                                </Button>
                                                            </>
                                                        )}
                                                    {can.verify_payment &&
                                                        payment.status ===
                                                            'CONFIRMED' && (
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() =>
                                                                    refundPayment(
                                                                        payment,
                                                                    )
                                                                }
                                                            >
                                                                Refund
                                                            </Button>
                                                        )}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}

                            {isIssued &&
                                can.record_payment &&
                                state.outstanding_minor > 0 && (
                                    <form
                                        onSubmit={submitPayment}
                                        className="space-y-3 border-t border-border/70 p-5"
                                    >
                                        <p className="text-sm font-semibold">
                                            Catat pembayaran manual
                                        </p>
                                        <div className="grid gap-3 sm:grid-cols-3">
                                            <div className="grid gap-2">
                                                <Label>Jumlah (Rp)</Label>
                                                <Input
                                                    type="number"
                                                    min={1}
                                                    max={
                                                        state.outstanding_minor
                                                    }
                                                    value={
                                                        paymentForm.data
                                                            .amount_minor
                                                    }
                                                    onChange={(event) =>
                                                        paymentForm.setData(
                                                            'amount_minor',
                                                            Number(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Metode</Label>
                                                <select
                                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                                    value={
                                                        paymentForm.data.method
                                                    }
                                                    onChange={(event) =>
                                                        paymentForm.setData(
                                                            'method',
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="BANK_TRANSFER">
                                                        Transfer bank
                                                    </option>
                                                    <option value="CASH">
                                                        Tunai
                                                    </option>
                                                    <option value="QRIS">
                                                        QRIS
                                                    </option>
                                                    <option value="EWALLET">
                                                        Dompet digital
                                                    </option>
                                                    <option value="OTHER">
                                                        Lainnya
                                                    </option>
                                                </select>
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Tanggal diterima</Label>
                                                <Input
                                                    type="date"
                                                    max={todayISO()}
                                                    value={
                                                        paymentForm.data
                                                            .received_at
                                                    }
                                                    onChange={(event) =>
                                                        paymentForm.setData(
                                                            'received_at',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="grid gap-2">
                                                <Label>
                                                    Referensi transfer{' '}
                                                    <span className="font-normal text-muted-foreground">
                                                        (opsional)
                                                    </span>
                                                </Label>
                                                <Input
                                                    value={
                                                        paymentForm.data
                                                            .provider_reference
                                                    }
                                                    onChange={(event) =>
                                                        paymentForm.setData(
                                                            'provider_reference',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>
                                                    Tautan bukti{' '}
                                                    <span className="font-normal text-muted-foreground">
                                                        (opsional)
                                                    </span>
                                                </Label>
                                                <Input
                                                    type="url"
                                                    value={
                                                        paymentForm.data
                                                            .proof_url
                                                    }
                                                    onChange={(event) =>
                                                        paymentForm.setData(
                                                            'proof_url',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={paymentForm.processing}
                                        >
                                            Catat pembayaran
                                        </Button>
                                        <p className="text-xs text-muted-foreground">
                                            Pembayaran berstatus menunggu
                                            verifikasi dan belum mengurangi sisa
                                            tagihan sampai diverifikasi.
                                        </p>
                                    </form>
                                )}
                        </Panel>
                    </div>

                    <div className="space-y-6">
                        <Panel title="Status">
                            <div className="space-y-3 p-5 text-sm">
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Status pembayaran
                                    </span>
                                    <StatusBadge
                                        status={state.value}
                                        label={state.label}
                                    />
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Dokumen
                                    </span>
                                    <StatusBadge
                                        status={invoice.document_status}
                                    />
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Tanggal terbit
                                    </span>
                                    <span>
                                        {formatDate(invoice.issue_date)}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Jatuh tempo
                                    </span>
                                    <span>{formatDate(invoice.due_date)}</span>
                                </div>
                            </div>
                        </Panel>

                        <Panel title="Terkait">
                            <div className="space-y-2 p-5">
                                {invoice.booking && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full justify-start"
                                    >
                                        <Link
                                            href={`${base}/bookings/${invoice.booking.id}`}
                                        >
                                            Booking {invoice.booking.reference}
                                        </Link>
                                    </Button>
                                )}
                                {invoice.job && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full justify-start"
                                    >
                                        <Link
                                            href={`${base}/jobs/${invoice.job.id}`}
                                        >
                                            Pekerjaan {invoice.job.reference}
                                        </Link>
                                    </Button>
                                )}
                                {invoice.customer && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full justify-start"
                                    >
                                        <Link
                                            href={`${base}/customers/${invoice.customer.id}`}
                                        >
                                            Pelanggan
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </Panel>

                        <Panel title="Catatan privat">
                            <p className="px-5 py-4 text-xs text-muted-foreground">
                                Invoice ini tidak menampilkan biaya internal
                                atau margin kepada pelanggan. Status pembayaran
                                di Customer Hub dihitung dari data yang sama.
                            </p>
                        </Panel>
                    </div>
                </div>
            </div>
        </>
    );
}

InvoiceShow.layout = {
    breadcrumbs: [{ title: 'Invoice', href: '/invoices' }],
};
