import { Head, Link, router, usePage } from '@inertiajs/react';
import { Inbox, Search } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateShort, formatDateTime } from '@/lib/format';
import type { CurrentWorkspace, Paginated } from '@/types';

type InquiryRow = {
    id: number;
    reference: string;
    status: string;
    booking_model: string;
    booker_name: string;
    requested_date: string | null;
    target_deadline: string | null;
    created_at: string;
    customer?: { name: string } | null;
    service_snapshot?: { name?: string } | null;
};

export default function InquiriesIndex({
    inquiries,
    filters,
    statuses,
}: {
    inquiries: Paginated<InquiryRow>;
    filters: { status: string; search: string };
    statuses: Array<{ value: string; label: string }>;
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    const search = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const params: Record<string, string> = {};
        const value = (form.get('search') as string) ?? '';
        const status = (form.get('status') as string) ?? '';

        if (value) params.search = value;
        if (status) params.status = status;
        router.get(`${base}/inquiries`, params, { preserveState: true });
    };

    return (
        <>
            <Head title="Kotak masuk" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Permintaan"
                    title="Kotak masuk"
                    description="Semua permintaan masuk dari halaman publik, termasuk janji temu, tanggal acara, dan brief proyek."
                />

                <form
                    onSubmit={search}
                    className="flex flex-col gap-2 rounded-xl border border-border bg-white p-3 sm:flex-row"
                >
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Cari referensi, nama, email, atau telepon"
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

                {inquiries.data.length === 0 ? (
                    <EmptyState
                        icon={Inbox}
                        title="Belum ada permintaan"
                        description="Permintaan dari halaman publik akan muncul di sini. Pastikan minimal satu layanan sudah diterbitkan."
                        action={
                            <Button asChild variant="outline">
                                <Link href={`${base}/services`}>
                                    Lihat layanan
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <div className="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                        <div className="hidden grid-cols-[1.2fr_1fr_1fr_0.8fr_0.9fr] gap-4 border-b border-border/70 bg-muted/40 px-5 py-3 text-xs font-semibold tracking-wide text-muted-foreground uppercase md:grid">
                            <span>Permintaan</span>
                            <span>Pelanggan</span>
                            <span>Layanan</span>
                            <span>Tanggal</span>
                            <span>Status</span>
                        </div>
                        <div className="divide-y divide-border/70">
                            {inquiries.data.map((inquiry) => (
                                <Link
                                    key={inquiry.id}
                                    href={`${base}/inquiries/${inquiry.id}`}
                                    className="grid gap-2 px-5 py-4 transition hover:bg-muted/40 md:grid-cols-[1.2fr_1fr_1fr_0.8fr_0.9fr] md:items-center md:gap-4"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {inquiry.reference}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {formatDateTime(inquiry.created_at)}
                                        </p>
                                    </div>
                                    <p className="text-sm">
                                        {inquiry.customer?.name ??
                                            inquiry.booker_name}
                                    </p>
                                    <div>
                                        <p className="text-sm">
                                            {inquiry.service_snapshot?.name ??
                                                '—'}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {inquiry.booking_model.replaceAll(
                                                '_',
                                                ' ',
                                            )}
                                        </p>
                                    </div>
                                    <p className="text-sm">
                                        {formatDateShort(
                                            inquiry.requested_date ??
                                                inquiry.target_deadline,
                                        )}
                                    </p>
                                    <StatusBadge status={inquiry.status} />
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                {inquiries.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm">
                        <p className="text-muted-foreground">
                            {inquiries.from}–{inquiries.to} dari{' '}
                            {inquiries.total}
                        </p>
                        <div className="flex gap-2">
                            {inquiries.prev_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={inquiries.prev_page_url}>
                                        Sebelumnya
                                    </Link>
                                </Button>
                            )}
                            {inquiries.next_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={inquiries.next_page_url}>
                                        Berikutnya
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

InquiriesIndex.layout = {
    breadcrumbs: [{ title: 'Kotak masuk', href: '/inquiries' }],
};
