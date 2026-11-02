import { Form } from '@inertiajs/react';
import { ExternalLink, FileText, MapPin } from 'lucide-react';

import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';

export type CustomerPayload = {
    business: {
        name: string;
        slug: string;
        tagline?: string | null;
        description?: string | null;
        email?: string | null;
        phone?: string | null;
        website?: string | null;
        address?: string | null;
        brand_color?: string | null;
    };
    reference: string;
    status: string;
    status_label: string;
    next_step: string;
    created_at: string;
    booker: { name: string; email: string | null; phone: string | null };
    recipient: { name: string } | null;
    service: {
        name: string;
        booking_model: string;
        duration_minutes: number | null;
        base_price_minor: number;
        currency: string;
        package: { name: string; price_minor: number } | null;
        addons: Array<{ name: string; price_minor: number }>;
        cancellation_policy: string | null;
        booking_terms: string | null;
    };
    request: {
        date: string | null;
        end_date: string | null;
        start_time: string | null;
        end_time: string | null;
        timezone: string;
        location: string | null;
        budget_minor: number | null;
        target_deadline: string | null;
        answers: Record<string, unknown>;
    };
    quotations: Array<{
        id: number;
        reference: string;
        version: number;
        status: string;
        status_label: string;
        currency: string;
        subtotal_minor: number;
        discount_minor: number;
        total_minor: number;
        deposit_percent: number;
        valid_until: string | null;
        terms: string | null;
        is_expired: boolean;
        can_respond: boolean;
        accepted_at: string | null;
        declined_at: string | null;
        items: Array<{
            description: string;
            quantity: number;
            unit_price_minor: number;
            total_minor: number;
        }>;
    }>;
    booking: {
        reference: string;
        status: string;
        status_label: string;
        date: string | null;
        end_date: string | null;
        start_time: string | null;
        end_time: string | null;
        timezone: string;
        location: string | null;
        agreed_total_minor: number;
        currency: string;
        confirmed_at: string | null;
        cancelled_at: string | null;
        cancel_reason: string | null;
        job: {
            reference: string;
            title: string;
            status: string;
            status_label: string;
            due_date: string | null;
            customer_notes: string | null;
            delivery_links: Array<{ label: string; url: string }>;
        } | null;
        invoices: Array<{
            id: number;
            number: string;
            currency: string;
            total_minor: number;
            paid_minor: number;
            outstanding_minor: number;
            payment_state: string;
            payment_state_label: string;
            issue_date: string | null;
            due_date: string | null;
            schedules: Array<{
                label: string;
                amount_minor: number;
                due_date: string;
            }>;
        }>;
    } | null;
    claim: {
        can_claim: boolean;
        is_linked: boolean;
        requires_account: boolean;
    };
};

export function CustomerRequestView({
    payload,
    token,
}: {
    payload: CustomerPayload;
    token?: string;
}) {
    const { business, request, service } = payload;

    return (
        <div className="space-y-6">
            <section className="overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
                <div
                    className="px-6 py-8 text-white"
                    style={{
                        backgroundColor: business.brand_color || '#107B72',
                    }}
                >
                    <p className="text-xs tracking-[0.18em] text-white/70 uppercase">
                        {business.name}
                    </p>
                    <h1 className="mt-2 text-2xl font-semibold">
                        {payload.reference}
                    </h1>
                    <p className="mt-1 text-sm text-white/80">
                        {service.name} ·{' '}
                        {payload.created_at
                            ? formatDateTime(payload.created_at)
                            : ''}
                    </p>
                    <div className="mt-4 flex flex-wrap items-center gap-2">
                        <StatusBadge status={payload.status} />
                        {payload.booking && (
                            <StatusBadge
                                status={payload.booking.status}
                                label={`Booking: ${payload.booking.status_label}`}
                            />
                        )}
                    </div>
                </div>
                <div className="border-b border-border/70 bg-[#f9fbfa] px-6 py-4 text-sm">
                    {payload.next_step}
                </div>
                <div className="grid gap-5 p-6 sm:grid-cols-2">
                    <Info label="Pelanggan">
                        {payload.booker.name}
                        <span className="block text-xs text-muted-foreground">
                            {payload.booker.email ?? payload.booker.phone ?? ''}
                        </span>
                    </Info>
                    <Info label="Jadwal diminta">
                        {formatDate(request.date)}
                        {request.end_date && request.end_date !== request.date
                            ? ` – ${formatDate(request.end_date)}`
                            : ''}
                        <span className="block text-xs text-muted-foreground">
                            {request.start_time ?? ''}
                            {request.end_time
                                ? ` – ${request.end_time}`
                                : ''}{' '}
                            {request.timezone}
                        </span>
                    </Info>
                    <Info label="Lokasi">
                        <span className="inline-flex items-start gap-1">
                            <MapPin className="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                            {request.location ?? 'Akan dikonfirmasi'}
                        </span>
                    </Info>
                    <Info label="Estimasi nilai">
                        {formatMoney(
                            service.package?.price_minor ??
                                service.base_price_minor,
                            service.currency,
                        )}
                    </Info>
                    {request.target_deadline && (
                        <Info label="Target selesai">
                            {formatDate(request.target_deadline)}
                        </Info>
                    )}
                    {request.budget_minor ? (
                        <Info label="Anggaran">
                            {formatMoney(request.budget_minor)}
                        </Info>
                    ) : null}
                    {service.package && (
                        <Info label="Paket">{service.package.name}</Info>
                    )}
                    {service.addons.length > 0 && (
                        <Info label="Add-on">
                            {service.addons
                                .map((addon) => addon.name)
                                .join(', ')}
                        </Info>
                    )}
                </div>
                {Object.keys(request.answers ?? {}).length > 0 && (
                    <div className="border-t border-border/70 px-6 py-5">
                        <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                            Detail permintaan
                        </p>
                        <dl className="mt-3 space-y-2 text-sm">
                            {Object.entries(request.answers)
                                .filter(
                                    ([, value]) =>
                                        value !== null &&
                                        value !== undefined &&
                                        !(
                                            typeof value === 'string' &&
                                            value.trim() === ''
                                        ),
                                )
                                .map(([key, value]) => (
                                    <div
                                        key={key}
                                        className="grid gap-1 sm:grid-cols-[160px_1fr]"
                                    >
                                        <dt className="text-muted-foreground">
                                            {key.replaceAll('_', ' ')}
                                        </dt>
                                        <dd className="whitespace-pre-wrap">
                                            {String(value)}
                                        </dd>
                                    </div>
                                ))}
                        </dl>
                    </div>
                )}
                {(service.cancellation_policy || service.booking_terms) && (
                    <div className="border-t border-border/70 px-6 py-5 text-sm">
                        {service.cancellation_policy && (
                            <div>
                                <p className="font-medium">
                                    Kebijakan pembatalan
                                </p>
                                <p className="mt-1 whitespace-pre-wrap text-muted-foreground">
                                    {service.cancellation_policy}
                                </p>
                            </div>
                        )}
                        {service.booking_terms && (
                            <div className="mt-4">
                                <p className="font-medium">Syarat booking</p>
                                <p className="mt-1 whitespace-pre-wrap text-muted-foreground">
                                    {service.booking_terms}
                                </p>
                            </div>
                        )}
                    </div>
                )}
            </section>

            {payload.quotations.length > 0 && (
                <section className="space-y-4">
                    <h2 className="text-lg font-semibold">Penawaran</h2>
                    {payload.quotations.map((quotation) => (
                        <div
                            key={quotation.id}
                            className="rounded-2xl border border-border bg-white p-5 shadow-sm"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="font-semibold">
                                        {quotation.reference} · versi{' '}
                                        {quotation.version}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Berlaku sampai{' '}
                                        {formatDate(quotation.valid_until)}
                                    </p>
                                </div>
                                <StatusBadge
                                    status={quotation.status}
                                    label={quotation.status_label}
                                />
                            </div>
                            <div className="mt-4 divide-y divide-border/70">
                                {quotation.items.map((item) => (
                                    <div
                                        key={item.description}
                                        className="flex items-center justify-between gap-3 py-2 text-sm"
                                    >
                                        <span>
                                            {item.description} × {item.quantity}
                                        </span>
                                        <span>
                                            {formatMoney(item.total_minor)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                            <div className="mt-3 flex items-center justify-between border-t border-border/70 pt-3 font-semibold">
                                <span>Total</span>
                                <span>
                                    {formatMoney(
                                        quotation.total_minor,
                                        quotation.currency,
                                    )}
                                </span>
                            </div>
                            {quotation.terms && (
                                <p className="mt-3 text-xs whitespace-pre-wrap text-muted-foreground">
                                    {quotation.terms}
                                </p>
                            )}

                            {token && quotation.can_respond && (
                                <div className="mt-5 flex flex-col gap-2 sm:flex-row">
                                    <Form
                                        action={`/access/${token}/quotations/${quotation.id}/accept`}
                                        method="post"
                                        className="flex flex-1 gap-2"
                                        onBefore={() =>
                                            confirm(
                                                'Terima penawaran ini? Persetujuan akan dikunci dan tidak dapat diubah.',
                                            )
                                        }
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                className="w-full sm:w-auto"
                                            >
                                                Terima penawaran
                                            </Button>
                                        )}
                                    </Form>
                                    <Form
                                        action={`/access/${token}/quotations/${quotation.id}/decline`}
                                        method="post"
                                        className="flex flex-1 gap-2"
                                        onBefore={() =>
                                            confirm('Tolak penawaran ini?')
                                        }
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={processing}
                                                className="w-full sm:w-auto"
                                            >
                                                Tolak
                                            </Button>
                                        )}
                                    </Form>
                                </div>
                            )}
                        </div>
                    ))}
                </section>
            )}

            {payload.booking && (
                <section className="space-y-4">
                    <h2 className="text-lg font-semibold">Booking</h2>
                    <div className="rounded-2xl border border-border bg-white p-5 shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p className="font-semibold">
                                {payload.booking.reference}
                            </p>
                            <StatusBadge
                                status={payload.booking.status}
                                label={payload.booking.status_label}
                            />
                        </div>
                        <div className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <Info label="Tanggal">
                                {formatDate(payload.booking.date)}
                                {payload.booking.end_date &&
                                payload.booking.end_date !==
                                    payload.booking.date
                                    ? ` – ${formatDate(payload.booking.end_date)}`
                                    : ''}
                            </Info>
                            <Info label="Waktu">
                                {payload.booking.start_time ?? '—'}
                                {payload.booking.end_time
                                    ? ` – ${payload.booking.end_time}`
                                    : ''}{' '}
                                {payload.booking.timezone}
                            </Info>
                            <Info label="Lokasi">
                                {payload.booking.location ?? '—'}
                            </Info>
                            <Info label="Nilai kesepakatan">
                                {formatMoney(
                                    payload.booking.agreed_total_minor,
                                    payload.booking.currency,
                                )}
                            </Info>
                        </div>
                        {payload.booking.cancel_reason && (
                            <p className="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                                {payload.booking.cancel_reason}
                            </p>
                        )}

                        {payload.booking.job && (
                            <div className="mt-5 rounded-xl border border-border/70 bg-[#f9fbfa] p-4">
                                <div className="flex items-center justify-between gap-3">
                                    <p className="text-sm font-semibold">
                                        Progres pekerjaan
                                    </p>
                                    <StatusBadge
                                        status={payload.booking.job.status}
                                        label={payload.booking.job.status_label}
                                    />
                                </div>
                                {payload.booking.job.customer_notes && (
                                    <p className="mt-2 text-sm whitespace-pre-wrap text-muted-foreground">
                                        {payload.booking.job.customer_notes}
                                    </p>
                                )}
                                {payload.booking.job.delivery_links.length >
                                    0 && (
                                    <div className="mt-3 space-y-2">
                                        {payload.booking.job.delivery_links.map(
                                            (link) => (
                                                <a
                                                    key={link.url}
                                                    href={link.url}
                                                    target="_blank"
                                                    rel="noreferrer noopener"
                                                    className="flex items-center gap-2 text-sm text-primary hover:underline"
                                                >
                                                    <ExternalLink className="size-4" />
                                                    {link.label}
                                                </a>
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>
                        )}

                        {payload.booking.invoices.length > 0 && (
                            <div className="mt-5">
                                <p className="text-sm font-semibold">Invoice</p>
                                <div className="mt-2 space-y-2">
                                    {payload.booking.invoices.map((invoice) => (
                                        <div
                                            key={invoice.id}
                                            className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border/70 px-3 py-2 text-sm"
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
                                                <p>
                                                    {formatMoney(
                                                        invoice.total_minor,
                                                        invoice.currency,
                                                    )}
                                                </p>
                                                <StatusBadge
                                                    status={
                                                        invoice.payment_state
                                                    }
                                                    label={
                                                        invoice.payment_state_label
                                                    }
                                                />
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </section>
            )}

            {business.phone && (
                <div className="flex items-center gap-2 rounded-xl border border-border bg-white p-4 text-sm text-muted-foreground">
                    <FileText className="size-4 text-primary" />
                    Butuh bantuan? Hubungi {business.name} di {business.phone}.
                </div>
            )}
        </div>
    );
}

function Info({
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
