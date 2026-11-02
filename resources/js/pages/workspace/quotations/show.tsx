import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Send } from 'lucide-react';

import AlertError from '@/components/alert-error';
import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';
import { usePageErrors } from '@/hooks/use-page-errors';
import type { CurrentWorkspace } from '@/types';

export default function QuotationShow({
    quotation,
    canManage,
}: {
    quotation: {
        id: number;
        reference: string;
        version: number;
        status: string;
        currency: string;
        subtotal_minor: number;
        discount_minor: number;
        total_minor: number;
        deposit_percent: number;
        valid_until: string | null;
        terms: string | null;
        notes: string | null;
        sent_at: string | null;
        accepted_at: string | null;
        declined_at: string | null;
        accepted_snapshot: Record<string, unknown> | null;
        created_at: string;
        inquiry: {
            id: number;
            reference: string;
            booker_name: string;
            booker_email: string | null;
            customer?: {
                id: number;
                name: string;
                email: string | null;
            } | null;
            service?: { name: string } | null;
        };
        items: Array<{
            id: number;
            description: string;
            quantity: number;
            unit_price_minor: number;
            total_minor: number;
        }>;
        booking?: { id: number; reference: string; status: string } | null;
    };
    canManage: boolean;
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;
    const pageErrors = usePageErrors();

    const form = useForm({
        items: quotation.items.map((item) => ({
            description: item.description,
            quantity: item.quantity,
            unit_price_minor: item.unit_price_minor,
        })),
        discount_minor: quotation.discount_minor,
        deposit_percent: quotation.deposit_percent,
        valid_until: quotation.valid_until ?? '',
        terms: quotation.terms ?? '',
        notes: quotation.notes ?? '',
    });

    const isDraft = quotation.status === 'DRAFT';

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.patch(`${base}/quotations/${quotation.id}`, {
            preserveScroll: true,
        });
    };

    const send = () => {
        if (
            !confirm(
                'Kirim penawaran ini ke pelanggan? Versi terbuka lain akan digantikan.',
            )
        ) {
            return;
        }
        router.post(`${base}/quotations/${quotation.id}/send`);
    };

    return (
        <>
            <Head title={quotation.reference} />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow={`Penawaran versi ${quotation.version}`}
                    title={quotation.reference}
                    description={`${quotation.inquiry.customer?.name ?? quotation.inquiry.booker_name} · ${quotation.inquiry.service?.name ?? 'Layanan'}`}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link
                                    href={`${base}/inquiries/${quotation.inquiry.id}`}
                                >
                                    Kembali ke permintaan
                                </Link>
                            </Button>
                            {isDraft && canManage && (
                                <Button onClick={send}>
                                    <Send className="size-4" /> Kirim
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

                <div className="grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
                    <Panel title="Rincian penawaran">
                        {isDraft && canManage ? (
                            <form onSubmit={submit} className="space-y-4 p-5">
                                {form.data.items.map((item, index) => (
                                    <div
                                        key={index}
                                        className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_80px_130px]"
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
                                    </div>
                                ))}

                                <div className="grid gap-4 sm:grid-cols-2">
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
                                    <div className="grid gap-2">
                                        <Label>Deposit (%)</Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            max={100}
                                            value={form.data.deposit_percent}
                                            onChange={(event) =>
                                                form.setData(
                                                    'deposit_percent',
                                                    Number(event.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Berlaku sampai</Label>
                                        <Input
                                            type="date"
                                            value={form.data.valid_until}
                                            onChange={(event) =>
                                                form.setData(
                                                    'valid_until',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label>Syarat & ketentuan</Label>
                                    <textarea
                                        className="min-h-24 rounded-md border border-input px-3 py-2 text-sm"
                                        value={form.data.terms}
                                        onChange={(event) =>
                                            form.setData(
                                                'terms',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    Simpan perubahan draf
                                </Button>
                            </form>
                        ) : (
                            <>
                                <div className="divide-y divide-border/70">
                                    {quotation.items.map((item) => (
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
                                            {formatMoney(
                                                quotation.subtotal_minor,
                                            )}
                                        </span>
                                    </div>
                                    <div className="flex justify-between text-muted-foreground">
                                        <span>Diskon</span>
                                        <span>
                                            −
                                            {formatMoney(
                                                quotation.discount_minor,
                                            )}
                                        </span>
                                    </div>
                                    <div className="flex justify-between border-t border-border/70 pt-2 text-base font-semibold">
                                        <span>Total</span>
                                        <span>
                                            {formatMoney(
                                                quotation.total_minor,
                                                quotation.currency,
                                            )}
                                        </span>
                                    </div>
                                </div>
                                {quotation.terms && (
                                    <div className="border-t border-border/70 p-5">
                                        <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                            Syarat & ketentuan
                                        </p>
                                        <p className="mt-2 text-sm whitespace-pre-wrap">
                                            {quotation.terms}
                                        </p>
                                    </div>
                                )}
                            </>
                        )}
                    </Panel>

                    <div className="space-y-6">
                        <Panel title="Status">
                            <div className="space-y-3 p-5 text-sm">
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Status
                                    </span>
                                    <StatusBadge status={quotation.status} />
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Berlaku sampai
                                    </span>
                                    <span>
                                        {formatDate(quotation.valid_until)}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Dikirim
                                    </span>
                                    <span>
                                        {formatDateTime(quotation.sent_at)}
                                    </span>
                                </div>
                                {quotation.accepted_at && (
                                    <div className="flex items-center justify-between">
                                        <span className="text-muted-foreground">
                                            Diterima
                                        </span>
                                        <span>
                                            {formatDateTime(
                                                quotation.accepted_at,
                                            )}
                                        </span>
                                    </div>
                                )}
                                {quotation.booking && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/bookings/${quotation.booking.id}`}
                                        >
                                            Booking{' '}
                                            {quotation.booking.reference}
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </Panel>

                        {quotation.accepted_snapshot && (
                            <Panel title="Snapshot persetujuan">
                                <div className="space-y-2 p-5 text-sm">
                                    <p className="text-muted-foreground">
                                        Diterima pada{' '}
                                        {formatDateTime(quotation.accepted_at)}
                                    </p>
                                    <p className="font-medium">
                                        Total terkunci:{' '}
                                        {formatMoney(
                                            Number(
                                                quotation.accepted_snapshot
                                                    .total_minor ?? 0,
                                            ),
                                        )}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Rincian item dan syarat pada snapshot
                                        ini tidak berubah meskipun katalog
                                        layanan diperbarui.
                                    </p>
                                </div>
                            </Panel>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

QuotationShow.layout = {
    breadcrumbs: [{ title: 'Penawaran', href: '/inquiries' }],
};
