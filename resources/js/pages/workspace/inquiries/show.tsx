import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Plus, Send, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

type Item = { description: string; quantity: number; unit_price_minor: number };

export default function InquiryShow({
    inquiry,
    customerBookings,
    customerInvoices,
    allowedTransitions,
}: {
    inquiry: {
        id: number;
        reference: string;
        status: string;
        booking_model: string;
        booker_name: string;
        booker_email: string | null;
        booker_phone: string | null;
        recipient_name: string | null;
        internal_notes: string | null;
        requested_date: string | null;
        requested_end_date: string | null;
        requested_start_time: string | null;
        requested_end_time: string | null;
        location: string | null;
        target_deadline: string | null;
        budget_minor: number | null;
        answers: Record<string, unknown> | null;
        service_snapshot: Record<string, unknown>;
        created_at: string;
        customer?: {
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
            notes: string | null;
        } | null;
        service?: { name: string } | null;
        quotations?: Array<{
            id: number;
            reference: string;
            version: number;
            status: string;
            total_minor: number;
            valid_until: string | null;
            created_at: string;
        }>;
        booking?: { id: number; reference: string; status: string } | null;
        activity_logs?: Array<{
            id: number;
            action: string;
            actor_name: string | null;
            created_at: string;
        }>;
    };
    customerBookings: number;
    customerInvoices: Array<{
        id: number;
        number: string;
        total_minor: number;
        outstanding_minor: number;
        state: string;
    }>;
    allowedTransitions: Array<{ value: string; label: string }>;
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const canQuote = permissions.includes('quotation.manage');
    const canUpdate =
        permissions.includes('inquiry.update') || permissions.includes('*');
    const [showQuoteForm, setShowQuoteForm] = useState(false);

    const quoteForm = useForm({
        items: [
            { description: '', quantity: 1, unit_price_minor: 0 },
        ] as Item[],
        discount_minor: 0,
        deposit_percent: 0,
        valid_until: new Date(Date.now() + 14 * 86400000)
            .toISOString()
            .slice(0, 10),
        terms: '',
        notes: '',
    });

    const statusForm = useForm({
        status: '',
        internal_notes: inquiry.internal_notes ?? '',
    });

    const addItem = () =>
        quoteForm.setData('items', [
            ...quoteForm.data.items,
            { description: '', quantity: 1, unit_price_minor: 0 },
        ]);

    const removeItem = (index: number) =>
        quoteForm.setData(
            'items',
            quoteForm.data.items.filter((_, i) => i !== index),
        );

    const submitQuote = (event: React.FormEvent) => {
        event.preventDefault();
        quoteForm.post(`${base}/inquiries/${inquiry.id}/quotations`, {
            preserveScroll: true,
            onSuccess: () => {
                setShowQuoteForm(false);
                quoteForm.reset();
            },
        });
    };

    const submitStatus = (event: React.FormEvent) => {
        event.preventDefault();
        statusForm.patch(`${base}/inquiries/${inquiry.id}`, {
            preserveScroll: true,
        });
    };

    const snapshot = inquiry.service_snapshot ?? {};
    const serviceName =
        typeof snapshot.name === 'string'
            ? snapshot.name
            : (inquiry.service?.name ?? 'Layanan');
    const canQuoteNow = ![
        'REJECTED',
        'CONVERTED',
        'CANCELLED',
        'EXPIRED',
    ].includes(inquiry.status);

    return (
        <>
            <Head title={inquiry.reference} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Permintaan"
                    title={inquiry.reference}
                    description={`${serviceName} · ${inquiry.booking_model.replaceAll('_', ' ')}`}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={`${base}/inquiries`}>Kembali</Link>
                            </Button>
                            {inquiry.booking && (
                                <Button asChild>
                                    <Link
                                        href={`${base}/bookings/${inquiry.booking.id}`}
                                    >
                                        Lihat booking
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[1.4fr_0.8fr]">
                    <div className="space-y-6">
                        <Panel title="Detail permintaan">
                            <div className="grid gap-5 p-5 sm:grid-cols-2">
                                <Field label="Status">
                                    <StatusBadge status={inquiry.status} />
                                </Field>
                                <Field label="Diterima">
                                    {formatDateTime(inquiry.created_at)}
                                </Field>
                                <Field label="Tanggal diminta">
                                    {formatDate(
                                        inquiry.requested_date ??
                                            inquiry.target_deadline,
                                    )}
                                </Field>
                                <Field label="Waktu">
                                    {inquiry.requested_start_time ?? '—'}
                                    {inquiry.requested_end_time
                                        ? ` – ${inquiry.requested_end_time}`
                                        : ''}
                                </Field>
                                <Field label="Lokasi">
                                    {inquiry.location ?? '—'}
                                </Field>
                                <Field label="Anggaran">
                                    {formatMoney(inquiry.budget_minor)}
                                </Field>
                            </div>
                            {inquiry.answers &&
                                Object.keys(inquiry.answers).length > 0 && (
                                    <div className="border-t border-border/70 px-5 py-4">
                                        <p className="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                            Jawaban formulir
                                        </p>
                                        <dl className="space-y-2">
                                            {Object.entries(inquiry.answers)
                                                .filter(
                                                    ([, value]) =>
                                                        value !== null &&
                                                        value !== undefined &&
                                                        !(
                                                            typeof value ===
                                                                'string' &&
                                                            value.trim() === ''
                                                        ),
                                                )
                                                .map(([key, value]) => (
                                                    <div
                                                        key={key}
                                                        className="grid gap-1 text-sm sm:grid-cols-[160px_1fr]"
                                                    >
                                                        <dt className="text-muted-foreground">
                                                            {key.replaceAll(
                                                                '_',
                                                                ' ',
                                                            )}
                                                        </dt>
                                                        <dd className="whitespace-pre-wrap">
                                                            {String(value)}
                                                        </dd>
                                                    </div>
                                                ))}
                                        </dl>
                                    </div>
                                )}
                        </Panel>

                        <Panel
                            title="Penawaran"
                            description="Versi baru tidak mengubah penawaran yang sudah diterima."
                            actions={
                                canQuote &&
                                canQuoteNow && (
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            setShowQuoteForm((value) => !value)
                                        }
                                    >
                                        <Plus className="size-4" />
                                        Penawaran baru
                                    </Button>
                                )
                            }
                        >
                            {(inquiry.quotations ?? []).length === 0 ? (
                                <p className="px-5 py-6 text-sm text-muted-foreground">
                                    Belum ada penawaran. Buat penawaran untuk
                                    mengirim harga dan ketentuan ke pelanggan.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {inquiry.quotations?.map((quotation) => (
                                        <Link
                                            key={quotation.id}
                                            href={`${base}/quotations/${quotation.id}`}
                                            className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-muted/40"
                                        >
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {quotation.reference} · v
                                                    {quotation.version}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Berlaku sampai{' '}
                                                    {formatDate(
                                                        quotation.valid_until,
                                                    )}
                                                </p>
                                            </div>
                                            <div className="text-right">
                                                <p className="text-sm font-semibold">
                                                    {formatMoney(
                                                        quotation.total_minor,
                                                    )}
                                                </p>
                                                <StatusBadge
                                                    status={quotation.status}
                                                />
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            )}

                            {showQuoteForm && (
                                <form
                                    onSubmit={submitQuote}
                                    className="space-y-4 border-t border-border/70 p-5"
                                >
                                    <div className="space-y-3">
                                        {quoteForm.data.items.map(
                                            (item, index) => (
                                                <div
                                                    key={index}
                                                    className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_80px_130px_36px]"
                                                >
                                                    <Input
                                                        placeholder="Deskripsi item"
                                                        value={item.description}
                                                        onChange={(event) =>
                                                            quoteForm.setData(
                                                                'items',
                                                                quoteForm.data.items.map(
                                                                    (
                                                                        current,
                                                                        i,
                                                                    ) =>
                                                                        i ===
                                                                        index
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
                                                            quoteForm.setData(
                                                                'items',
                                                                quoteForm.data.items.map(
                                                                    (
                                                                        current,
                                                                        i,
                                                                    ) =>
                                                                        i ===
                                                                        index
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
                                                        placeholder="Harga (Rp)"
                                                        value={
                                                            item.unit_price_minor
                                                        }
                                                        onChange={(event) =>
                                                            quoteForm.setData(
                                                                'items',
                                                                quoteForm.data.items.map(
                                                                    (
                                                                        current,
                                                                        i,
                                                                    ) =>
                                                                        i ===
                                                                        index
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
                                                        variant="ghost"
                                                        size="icon"
                                                        disabled={
                                                            quoteForm.data.items
                                                                .length === 1
                                                        }
                                                        onClick={() =>
                                                            removeItem(index)
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </div>
                                            ),
                                        )}
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={addItem}
                                        >
                                            <Plus className="size-4" /> Tambah
                                            item
                                        </Button>
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <div className="grid gap-2">
                                            <Label>Diskon (Rp)</Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                value={
                                                    quoteForm.data
                                                        .discount_minor
                                                }
                                                onChange={(event) =>
                                                    quoteForm.setData(
                                                        'discount_minor',
                                                        Number(
                                                            event.target.value,
                                                        ),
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
                                                value={
                                                    quoteForm.data
                                                        .deposit_percent
                                                }
                                                onChange={(event) =>
                                                    quoteForm.setData(
                                                        'deposit_percent',
                                                        Number(
                                                            event.target.value,
                                                        ),
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Berlaku sampai</Label>
                                            <Input
                                                type="date"
                                                value={
                                                    quoteForm.data.valid_until
                                                }
                                                onChange={(event) =>
                                                    quoteForm.setData(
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
                                            value={quoteForm.data.terms}
                                            onChange={(event) =>
                                                quoteForm.setData(
                                                    'terms',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>

                                    <InputError
                                        message={
                                            quoteForm.errors.items ??
                                            quoteForm.errors.discount_minor
                                        }
                                    />

                                    <Button
                                        type="submit"
                                        disabled={quoteForm.processing}
                                    >
                                        Simpan draf penawaran
                                    </Button>
                                </form>
                            )}
                        </Panel>

                        {canUpdate && (
                            <Panel title="Catatan internal">
                                <form
                                    onSubmit={submitStatus}
                                    className="space-y-4 p-5"
                                >
                                    <textarea
                                        className="min-h-28 w-full rounded-md border border-input px-3 py-2 text-sm"
                                        value={statusForm.data.internal_notes}
                                        onChange={(event) =>
                                            statusForm.setData(
                                                'internal_notes',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Hanya terlihat oleh tim workspace. Tidak pernah tampil ke pelanggan."
                                    />
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={statusForm.processing}
                                    >
                                        Simpan catatan
                                    </Button>
                                </form>
                            </Panel>
                        )}
                    </div>

                    <div className="space-y-6">
                        <Panel title="Pelanggan">
                            <div className="space-y-3 p-5 text-sm">
                                <div>
                                    <p className="font-medium">
                                        {inquiry.customer?.name ??
                                            inquiry.booker_name}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {inquiry.customer?.email ??
                                            inquiry.booker_email ??
                                            '—'}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {inquiry.customer?.phone ??
                                            inquiry.booker_phone ??
                                            '—'}
                                    </p>
                                </div>
                                {inquiry.recipient_name && (
                                    <div className="rounded-lg bg-muted/50 p-3">
                                        <p className="text-xs text-muted-foreground">
                                            Penerima layanan
                                        </p>
                                        <p>{inquiry.recipient_name}</p>
                                    </div>
                                )}
                                {inquiry.customer && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/customers/${inquiry.customer.id}`}
                                        >
                                            Buka profil pelanggan
                                        </Link>
                                    </Button>
                                )}
                                <div className="grid grid-cols-2 gap-2 text-center text-xs">
                                    <div className="rounded-lg bg-muted/60 p-3">
                                        <p className="text-lg font-semibold">
                                            {customerBookings}
                                        </p>
                                        <p className="text-muted-foreground">
                                            Booking
                                        </p>
                                    </div>
                                    <div className="rounded-lg bg-muted/60 p-3">
                                        <p className="text-lg font-semibold">
                                            {customerInvoices.length}
                                        </p>
                                        <p className="text-muted-foreground">
                                            Invoice
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </Panel>

                        {canUpdate && allowedTransitions.length > 0 && (
                            <Panel title="Ubah status">
                                <form
                                    onSubmit={submitStatus}
                                    className="space-y-3 p-5"
                                >
                                    <select
                                        className="h-9 w-full rounded-md border border-input bg-white px-3 text-sm"
                                        value={statusForm.data.status}
                                        onChange={(event) =>
                                            statusForm.setData(
                                                'status',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Pilih status</option>
                                        {allowedTransitions.map(
                                            (transition) => (
                                                <option
                                                    key={transition.value}
                                                    value={transition.value}
                                                >
                                                    {transition.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <InputError
                                        message={statusForm.errors.status}
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={
                                            statusForm.processing ||
                                            !statusForm.data.status
                                        }
                                    >
                                        <Send className="size-4" /> Terapkan
                                    </Button>
                                </form>
                            </Panel>
                        )}

                        <Panel title="Linimasa">
                            {(inquiry.activity_logs ?? []).length === 0 ? (
                                <p className="px-5 py-6 text-sm text-muted-foreground">
                                    Belum ada aktivitas tercatat.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border/70">
                                    {inquiry.activity_logs?.map((activity) => (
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
