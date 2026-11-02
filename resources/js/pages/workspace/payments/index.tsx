import { Head, Link, router, usePage } from '@inertiajs/react';
import { Wallet } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import AlertError from '@/components/alert-error';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import { usePageErrors } from '@/hooks/use-page-errors';
import type { CurrentWorkspace } from '@/types';

type PaymentRow = {
    id: number;
    reference: string;
    amount_minor: number;
    currency: string;
    method: string;
    status: string;
    received_at: string;
    provider_reference: string | null;
    notes: string | null;
    rejection_reason: string | null;
    invoice?: {
        id: number;
        number: string;
        customer?: { name: string } | null;
    } | null;
    recorder?: { name: string } | null;
    verifier?: { name: string } | null;
};

export default function PaymentsIndex({
    pending,
    recent,
    can,
}: {
    pending: PaymentRow[];
    recent: PaymentRow[];
    can: { verify: boolean; record: boolean };
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;
    const pageErrors = usePageErrors();

    const verify = (id: number) => {
        if (
            !confirm(
                'Verifikasi pembayaran ini? Sisa tagihan akan dihitung ulang.',
            )
        )
            return;
        router.post(
            `${base}/payments/${id}/verify`,
            {},
            { preserveScroll: true },
        );
    };

    const reject = (id: number) => {
        const reason = window.prompt('Alasan penolakan pembayaran:');
        if (!reason) return;
        router.post(
            `${base}/payments/${id}/reject`,
            { reason },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Pembayaran" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Keuangan"
                    title="Pembayaran"
                    description="Pembayaran manual dicatat sebagai pending sampai diverifikasi. Hanya pembayaran terverifikasi yang mengurangi tagihan."
                />
                {pageErrors.length > 0 && (
                    <AlertError
                        errors={pageErrors}
                        title="Tindakan tidak dapat diproses"
                    />
                )}

                <section className="rounded-xl border border-border bg-white shadow-sm">
                    <div className="border-b border-border/70 px-5 py-4">
                        <h2 className="text-sm font-semibold">
                            Menunggu verifikasi
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            {pending.length} pembayaran memerlukan tindakan.
                        </p>
                    </div>
                    {pending.length === 0 ? (
                        <div className="p-5">
                            <EmptyState
                                icon={Wallet}
                                title="Tidak ada antrean verifikasi"
                                description="Pembayaran baru yang dicatat tim akan muncul di sini."
                            />
                        </div>
                    ) : (
                        <div className="divide-y divide-border/70">
                            {pending.map((payment) => (
                                <div
                                    key={payment.id}
                                    className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {payment.reference} ·{' '}
                                            {formatMoney(
                                                payment.amount_minor,
                                                payment.currency,
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {payment.invoice?.number ?? '—'} ·{' '}
                                            {payment.invoice?.customer?.name ??
                                                '—'}{' '}
                                            ·{' '}
                                            {payment.method.replaceAll(
                                                '_',
                                                ' ',
                                            )}{' '}
                                            · {formatDate(payment.received_at)}
                                        </p>
                                        {payment.provider_reference && (
                                            <p className="text-xs text-muted-foreground">
                                                Ref:{' '}
                                                {payment.provider_reference}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge status={payment.status} />
                                        {can.verify && (
                                            <>
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        verify(payment.id)
                                                    }
                                                >
                                                    Verifikasi
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        reject(payment.id)
                                                    }
                                                >
                                                    Tolak
                                                </Button>
                                            </>
                                        )}
                                        {payment.invoice && (
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="ghost"
                                            >
                                                <Link
                                                    href={`${base}/invoices/${payment.invoice.id}`}
                                                >
                                                    Invoice
                                                </Link>
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <section className="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                    <div className="border-b border-border/70 px-5 py-4">
                        <h2 className="text-sm font-semibold">
                            Pembayaran terbaru
                        </h2>
                    </div>
                    {recent.length === 0 ? (
                        <p className="px-5 py-6 text-sm text-muted-foreground">
                            Belum ada pembayaran tercatat.
                        </p>
                    ) : (
                        <div className="divide-y divide-border/70">
                            {recent.map((payment) => (
                                <div
                                    key={payment.id}
                                    className="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div>
                                        <p className="text-sm font-medium">
                                            {payment.reference} ·{' '}
                                            {formatMoney(
                                                payment.amount_minor,
                                                payment.currency,
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {payment.invoice?.number ?? '—'} ·{' '}
                                            {payment.invoice?.customer?.name ??
                                                '—'}{' '}
                                            · {formatDate(payment.received_at)}
                                            {payment.recorder
                                                ? ` · dicatat ${payment.recorder.name}`
                                                : ''}
                                        </p>
                                    </div>
                                    <StatusBadge status={payment.status} />
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

PaymentsIndex.layout = {
    breadcrumbs: [{ title: 'Pembayaran', href: '/payments' }],
};
