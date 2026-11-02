import { Head, Link, router, usePage } from '@inertiajs/react';
import { ReceiptText, Search } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateShort, formatMoney } from '@/lib/format';
import type { CurrentWorkspace, Paginated } from '@/types';

type InvoiceRow = {
    id: number;
    number: string;
    customer: string | null;
    total_minor: number;
    paid_minor: number;
    outstanding_minor: number;
    document_status: string;
    state: string;
    state_label: string;
    due_date: string | null;
    issue_date: string | null;
};

export default function InvoicesIndex({
    invoices,
    filters,
}: {
    invoices: Paginated<InvoiceRow>;
    filters: { status: string; search: string };
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    const apply = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get(
            `${base}/invoices`,
            {
                search: (form.get('search') as string) ?? '',
                status: (form.get('status') as string) ?? '',
            },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Invoice" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Keuangan"
                    title="Invoice"
                    description="Status pembayaran dihitung dari alokasi pembayaran terverifikasi dan refund, bukan tombol manual."
                    actions={
                        <Button asChild>
                            <Link href={`${base}/invoices/create`}>
                                Buat invoice
                            </Link>
                        </Button>
                    }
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
                            placeholder="Cari nomor atau pelanggan"
                            className="pl-9"
                        />
                    </div>
                    <select
                        name="status"
                        defaultValue={filters.status}
                        className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                    >
                        <option value="">Semua dokumen</option>
                        <option value="DRAFT">Draf</option>
                        <option value="ISSUED">Diterbitkan</option>
                        <option value="VOID">Dibatalkan</option>
                    </select>
                    <Button type="submit" variant="outline">
                        Terapkan
                    </Button>
                </form>

                {invoices.data.length === 0 ? (
                    <EmptyState
                        icon={ReceiptText}
                        title="Belum ada invoice"
                        description="Buat invoice dari booking atau pekerjaan, lalu tambahkan jadwal deposit/termin/pelunasan."
                    />
                ) : (
                    <div className="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                        <div className="divide-y divide-border/70">
                            {invoices.data.map((invoice) => (
                                <Link
                                    key={invoice.id}
                                    href={`${base}/invoices/${invoice.id}`}
                                    className="grid gap-2 px-5 py-4 transition hover:bg-muted/40 sm:grid-cols-[1fr_1fr_0.9fr_0.8fr_auto] sm:items-center sm:gap-4"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {invoice.number}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Terbit{' '}
                                            {formatDateShort(
                                                invoice.issue_date,
                                            )}
                                        </p>
                                    </div>
                                    <p className="text-sm">
                                        {invoice.customer ?? '—'}
                                    </p>
                                    <div className="text-sm">
                                        <p>
                                            {formatMoney(invoice.total_minor)}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Sisa{' '}
                                            {formatMoney(
                                                invoice.outstanding_minor,
                                            )}
                                        </p>
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        Jatuh tempo
                                        <br />
                                        {formatDateShort(invoice.due_date)}
                                    </p>
                                    <StatusBadge
                                        status={invoice.state}
                                        label={invoice.state_label}
                                    />
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                {invoices.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm">
                        <p className="text-muted-foreground">
                            {invoices.from}–{invoices.to} dari {invoices.total}
                        </p>
                        <div className="flex gap-2">
                            {invoices.prev_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={invoices.prev_page_url}>
                                        Sebelumnya
                                    </Link>
                                </Button>
                            )}
                            {invoices.next_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={invoices.next_page_url}>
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

InvoicesIndex.layout = {
    breadcrumbs: [{ title: 'Invoice', href: '/invoices' }],
};
