import { Head, Link, router, usePage } from '@inertiajs/react';
import { CalendarDays, Search } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateShort, formatMoney } from '@/lib/format';
import type { CurrentWorkspace, Paginated } from '@/types';

type BookingRow = {
    id: number;
    reference: string;
    status: string;
    booking_model: string;
    local_date: string | null;
    local_start_time: string | null;
    agreed_total_minor: number;
    currency: string;
    customer?: { name: string } | null;
    service_snapshot?: { name?: string } | null;
};

export default function BookingsIndex({
    bookings,
    filters,
    statuses,
}: {
    bookings: Paginated<BookingRow>;
    filters: { status: string; search: string };
    statuses: Array<{ value: string; label: string }>;
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    const apply = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get(
            `${base}/bookings`,
            {
                search: (form.get('search') as string) ?? '',
                status: (form.get('status') as string) ?? '',
            },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Booking" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Reservasi"
                    title="Booking"
                    description="Booking adalah komitmen reservasi. Status pekerjaan dan pembayaran dikelola terpisah."
                />

                <form
                    onSubmit={apply}
                    className="flex flex-col gap-2 rounded-xl border border-border bg-white p-3 sm:flex-row"
                >
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Cari referensi atau nama pelanggan"
                            className="pl-9"
                        />
                    </div>
                    <select
                        name="status"
                        defaultValue={filters.status}
                        className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                    >
                        <option value="">Semua status</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        Terapkan
                    </Button>
                </form>

                {bookings.data.length === 0 ? (
                    <EmptyState
                        icon={CalendarDays}
                        title="Belum ada booking"
                        description="Booking muncul setelah permintaan dari halaman publik dibuat atau penawaran diterima."
                    />
                ) : (
                    <div className="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                        <div className="divide-y divide-border/70">
                            {bookings.data.map((booking) => (
                                <Link
                                    key={booking.id}
                                    href={`${base}/bookings/${booking.id}`}
                                    className="grid gap-2 px-5 py-4 transition hover:bg-muted/40 sm:grid-cols-[1.1fr_1fr_0.8fr_0.8fr_auto] sm:items-center sm:gap-4"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {booking.reference}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {booking.booking_model.replaceAll(
                                                '_',
                                                ' ',
                                            )}
                                        </p>
                                    </div>
                                    <p className="text-sm">
                                        {booking.customer?.name ?? '—'}
                                    </p>
                                    <p className="text-sm">
                                        {booking.service_snapshot?.name ?? '—'}
                                    </p>
                                    <div className="text-sm">
                                        <p>
                                            {formatDateShort(
                                                booking.local_date,
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {booking.local_start_time ?? ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3 sm:flex-col sm:items-end">
                                        <StatusBadge status={booking.status} />
                                        <span className="text-xs font-medium">
                                            {formatMoney(
                                                booking.agreed_total_minor,
                                                booking.currency,
                                            )}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                {bookings.last_page > 1 && (
                    <Pagination
                        from={bookings.from}
                        to={bookings.to}
                        total={bookings.total}
                        previous={bookings.prev_page_url}
                        next={bookings.next_page_url}
                    />
                )}
            </div>
        </>
    );
}

export function Pagination({
    from,
    to,
    total,
    previous,
    next,
}: {
    from: number | null;
    to: number | null;
    total: number;
    previous: string | null;
    next: string | null;
}) {
    return (
        <div className="flex items-center justify-between text-sm">
            <p className="text-muted-foreground">
                {from}–{to} dari {total}
            </p>
            <div className="flex gap-2">
                {previous && (
                    <Button asChild variant="outline" size="sm">
                        <Link href={previous}>Sebelumnya</Link>
                    </Button>
                )}
                {next && (
                    <Button asChild variant="outline" size="sm">
                        <Link href={next}>Berikutnya</Link>
                    </Button>
                )}
            </div>
        </div>
    );
}

BookingsIndex.layout = {
    breadcrumbs: [{ title: 'Booking', href: '/bookings' }],
};
