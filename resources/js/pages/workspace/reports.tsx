import { Head, Link, usePage } from '@inertiajs/react';
import { Banknote, CalendarCheck, ReceiptText, Wallet } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatCard } from '@/components/stat-card';
import { StatusBadge } from '@/components/status-badge';
import { formatDateShort, formatMoney } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

export default function ReportsPage({
    summary,
    jobCounts,
    recentInvoices,
}: {
    summary: {
        confirmed_bookings: number;
        booked_value_minor: number;
        invoiced_minor: number;
        paid_minor: number;
        outstanding_minor: number;
        invoice_count: number;
        overdue_count: number;
    };
    jobCounts: Record<string, number>;
    recentInvoices: Array<{
        id: number;
        number: string;
        total_minor: number;
        paid_minor: number;
        state: string;
        due_date: string | null;
    }>;
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    return (
        <>
            <Head title="Laporan" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Laporan"
                    title="Ringkasan bisnis"
                    description="Nilai booking, invoice, dan pembayaran dipisahkan agar tidak menyamakan nilai kontrak dengan uang yang sudah diterima."
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Nilai booking terkonfirmasi"
                        value={formatMoney(summary.booked_value_minor)}
                        hint={`${summary.confirmed_bookings} booking`}
                        icon={CalendarCheck}
                    />
                    <StatCard
                        label="Nilai invoice diterbitkan"
                        value={formatMoney(summary.invoiced_minor)}
                        hint={`${summary.invoice_count} invoice`}
                        icon={ReceiptText}
                    />
                    <StatCard
                        label="Pembayaran terverifikasi"
                        value={formatMoney(summary.paid_minor)}
                        hint="Hanya pembayaran berstatus confirmed"
                        icon={Banknote}
                    />
                    <StatCard
                        label="Sisa tagihan"
                        value={formatMoney(summary.outstanding_minor)}
                        hint={`${summary.overdue_count} lewat jatuh tempo`}
                        icon={Wallet}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
                    <Panel title="Invoice terbaru">
                        {recentInvoices.length === 0 ? (
                            <p className="px-5 py-6 text-sm text-muted-foreground">
                                Belum ada invoice diterbitkan.
                            </p>
                        ) : (
                            <div className="divide-y divide-border/70">
                                {recentInvoices.map((invoice) => (
                                    <Link
                                        key={invoice.id}
                                        href={`${base}/invoices/${invoice.id}`}
                                        className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/40"
                                    >
                                        <div>
                                            <p className="text-sm font-medium">
                                                {invoice.number}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Jatuh tempo{' '}
                                                {formatDateShort(
                                                    invoice.due_date,
                                                )}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="text-sm font-semibold">
                                                {formatMoney(
                                                    invoice.total_minor,
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Dibayar{' '}
                                                {formatMoney(
                                                    invoice.paid_minor,
                                                )}
                                            </p>
                                        </div>
                                        <StatusBadge status={invoice.state} />
                                    </Link>
                                ))}
                            </div>
                        )}
                    </Panel>

                    <Panel title="Pekerjaan per status">
                        <div className="space-y-3 p-5 text-sm">
                            {Object.keys(jobCounts).length === 0 && (
                                <p className="text-muted-foreground">
                                    Belum ada pekerjaan.
                                </p>
                            )}
                            {Object.entries(jobCounts).map(
                                ([status, count]) => (
                                    <div
                                        key={status}
                                        className="flex items-center justify-between gap-2"
                                    >
                                        <StatusBadge status={status} />
                                        <span className="font-semibold">
                                            {count}
                                        </span>
                                    </div>
                                ),
                            )}
                        </div>
                    </Panel>
                </div>

                <div className="rounded-xl border border-border bg-white p-5 text-xs text-muted-foreground">
                    <p className="font-medium text-foreground">
                        Definisi metrik
                    </p>
                    <ul className="mt-2 list-inside list-disc space-y-1">
                        <li>
                            Nilai booking = total disepakati pada booking
                            berstatus CONFIRMED.
                        </li>
                        <li>
                            Nilai invoice = total invoice berstatus dokumen
                            ISSUED.
                        </li>
                        <li>
                            Pembayaran = alokasi pembayaran CONFIRMED dikurangi
                            refund.
                        </li>
                        <li>
                            Sisa tagihan = total invoice dikurangi pembayaran
                            terverifikasi, minimal nol.
                        </li>
                    </ul>
                </div>
            </div>
        </>
    );
}

ReportsPage.layout = { breadcrumbs: [{ title: 'Laporan', href: '/reports' }] };
