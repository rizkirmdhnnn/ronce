import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { CalendarDays, Clock, FileText, Link2 } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney } from '@/lib/format';
import type { CustomerAccount } from '@/types';

export default function CustomerHubIndex({
    bookings,
    requests,
}: {
    bookings: Array<{
        id: number;
        reference: string;
        business: string;
        service: string;
        status: string;
        status_label: string;
        date: string | null;
        start_time: string | null;
        timezone: string;
        outstanding_minor: number;
        has_shared_delivery: boolean;
    }>;
    requests: Array<{
        reference: string;
        business: string;
        service: string;
        status: string;
        status_label: string;
        created_at: string;
    }>;
}) {
    const { auth } = usePage().props;
    const account = auth.customer as CustomerAccount | null;
    const claimForm = useForm({ access_token: '' });

    const claim = (event: React.FormEvent) => {
        event.preventDefault();
        const raw = claimForm.data.access_token.trim();
        const token = raw.includes('/access/')
            ? (raw.split('/access/').pop() ?? raw)
            : raw;
        claimForm.setData('access_token', token);
        claimForm.post('/customer/hub/claim', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Customer Hub" />
            <div className="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">
                <PageHeader
                    eyebrow="Customer Hub"
                    title={`Halo, ${account?.name ?? 'Pelanggan'}`}
                    description="Hanya booking yang tertaut dan terverifikasi ke akun ini yang ditampilkan. Catatan internal bisnis tidak pernah terlihat."
                    actions={
                        <Button asChild variant="outline">
                            <Link href="/">Beranda</Link>
                        </Button>
                    }
                />

                {requests.length > 0 && (
                    <section className="mt-8">
                        <h2 className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                            Menunggu tindakan bisnis
                        </h2>
                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            {requests.map((request) => (
                                <div
                                    key={request.reference}
                                    className="rounded-xl border border-border bg-white p-4"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-sm font-semibold">
                                            {request.reference}
                                        </p>
                                        <StatusBadge
                                            status={request.status}
                                            label={request.status_label}
                                        />
                                    </div>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {request.business} · {request.service}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Permintaan ini belum memiliki booking.
                                        Pantau tautan akses aman yang dikirim
                                        saat pengajuan.
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section className="mt-8">
                    <h2 className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                        Booking saya
                    </h2>

                    {bookings.length === 0 ? (
                        <div className="mt-3">
                            <EmptyState
                                icon={CalendarDays}
                                title="Belum ada booking tertaut"
                                description="Buka tautan akses aman dari email/WhatsApp bisnis, lalu tautkan ke akun ini. Penautan tidak terjadi hanya karena email sama."
                            />
                        </div>
                    ) : (
                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            {bookings.map((booking) => (
                                <Link
                                    key={booking.id}
                                    href={`/customer/hub/bookings/${booking.id}`}
                                    className="rounded-xl border border-border bg-white p-5 shadow-sm transition hover:border-primary/40 hover:shadow-md"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-xs text-muted-foreground">
                                                {booking.business}
                                            </p>
                                            <h3 className="mt-1 font-semibold">
                                                {booking.service}
                                            </h3>
                                        </div>
                                        <StatusBadge
                                            status={booking.status}
                                            label={booking.status_label}
                                        />
                                    </div>
                                    <div className="mt-4 flex flex-wrap gap-4 text-xs text-muted-foreground">
                                        <span className="inline-flex items-center gap-1">
                                            <CalendarDays className="size-3.5" />
                                            {formatDate(booking.date)}
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <Clock className="size-3.5" />
                                            {booking.start_time ?? '—'}{' '}
                                            {booking.timezone}
                                        </span>
                                        {booking.has_shared_delivery && (
                                            <span className="inline-flex items-center gap-1 text-primary">
                                                <Link2 className="size-3.5" />
                                                Hasil dibagikan
                                            </span>
                                        )}
                                    </div>
                                    {booking.outstanding_minor > 0 && (
                                        <p className="mt-3 text-xs font-medium text-amber-700">
                                            Sisa tagihan{' '}
                                            {formatMoney(
                                                booking.outstanding_minor,
                                            )}
                                        </p>
                                    )}
                                </Link>
                            ))}
                        </div>
                    )}
                </section>

                <section className="mt-10 rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 items-center justify-center rounded-xl bg-secondary text-primary">
                            <Link2 className="size-5" />
                        </span>
                        <div className="flex-1">
                            <h2 className="font-semibold">
                                Tautkan booking dari tautan aman
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Tempel tautan akses yang Anda terima dari
                                bisnis. Tautan ini membuktikan kepemilikan
                                akses; akun tetap harus memiliki email
                                terverifikasi.
                            </p>
                            <form
                                onSubmit={claim}
                                className="mt-4 flex flex-col gap-2 sm:flex-row"
                            >
                                <div className="flex-1">
                                    <Label
                                        htmlFor="access_token"
                                        className="sr-only"
                                    >
                                        Tautan akses
                                    </Label>
                                    <Input
                                        id="access_token"
                                        value={claimForm.data.access_token}
                                        onChange={(event) =>
                                            claimForm.setData(
                                                'access_token',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="https://.../access/tautan-panjang"
                                    />
                                    {claimForm.errors.access_token && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {claimForm.errors.access_token}
                                        </p>
                                    )}
                                </div>
                                <Button
                                    type="submit"
                                    disabled={claimForm.processing}
                                >
                                    Tautkan
                                </Button>
                            </form>
                        </div>
                    </div>
                </section>

                <p className="mt-6 flex items-center justify-center gap-2 text-xs text-muted-foreground">
                    <FileText className="size-4" />
                    Akun pelanggan gratis. Tidak perlu langganan untuk melihat
                    booking sendiri.
                </p>
            </div>
        </>
    );
}
