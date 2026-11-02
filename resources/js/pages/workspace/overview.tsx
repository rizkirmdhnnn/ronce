import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarCheck,
    ClipboardList,
    Files,
    Inbox,
    ReceiptText,
    Wallet,
} from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatCard } from '@/components/stat-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatMoney } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

export default function Overview({
    metrics,
    usage,
    recentPayments,
    recentActivity,
    can,
}: {
    metrics: {
        new_inquiries: number | null;
        quotations_awaiting: number | null;
        upcoming_bookings: number | null;
        active_jobs: number;
        completed_jobs: number;
        outstanding_minor: number | null;
        overdue_count: number | null;
    };
    usage: {
        services: number;
        members: number;
        service_limit: number;
        member_limit: number;
    };
    recentPayments: Array<{
        id: number;
        reference: string;
        amount_minor: number;
        status: string;
        received_at: string;
        invoice?: { number: string } | null;
    }>;
    recentActivity: Array<{
        id: number;
        action: string;
        actor_name: string | null;
        created_at: string;
    }>;
    can: {
        inquiries: boolean;
        bookings: boolean;
        finance: boolean;
        jobs: boolean;
        services: boolean;
    };
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    return (
        <>
            <Head title="Ikhtisar" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow={currentWorkspace.role_label}
                    title={`Selamat datang, ${currentWorkspace.name}`}
                    description="Ringkasan operasional workspace Anda. Semua angka dihitung dari data nyata pada workspace ini."
                    actions={
                        <>
                            {can.inquiries && (
                                <Button asChild variant="outline">
                                    <Link href={`${base}/inquiries`}>
                                        <Inbox className="size-4" /> Kotak masuk
                                    </Link>
                                </Button>
                            )}
                            {can.services && (
                                <Button asChild>
                                    <Link href={`${base}/services`}>
                                        Kelola layanan
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />

                {usage.services === 0 && can.services && (
                    <div className="rounded-2xl border border-primary/20 bg-[#e6f7f3] p-5">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-sm font-semibold text-[#142b3a]">
                                    Workspace Anda belum memiliki layanan.
                                </p>
                                <p className="mt-1 text-sm text-[#52656f]">
                                    Buat layanan pertama, pilih model booking,
                                    lalu terbitkan halaman publiknya.
                                </p>
                            </div>
                            <Button asChild className="shrink-0">
                                <Link href={`${base}/services/create`}>
                                    Buat layanan{' '}
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                        </div>
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {can.inquiries && metrics.new_inquiries !== null && (
                        <StatCard
                            label="Perlu ditinjau"
                            value={metrics.new_inquiries}
                            hint="Permintaan baru, ditinjau, atau butuh info"
                            icon={Inbox}
                            href={`${base}/inquiries?status=NEW`}
                        />
                    )}
                    {can.bookings && metrics.upcoming_bookings !== null && (
                        <StatCard
                            label="Booking mendatang"
                            value={metrics.upcoming_bookings}
                            hint="Booking terkonfirmasi dengan tanggal"
                            icon={CalendarCheck}
                            href={`${base}/bookings?status=CONFIRMED`}
                        />
                    )}
                    {can.jobs && (
                        <StatCard
                            label="Pekerjaan aktif"
                            value={metrics.active_jobs}
                            hint={`${metrics.completed_jobs} pekerjaan selesai`}
                            icon={Files}
                            href={`${base}/jobs`}
                        />
                    )}
                    {can.finance && metrics.outstanding_minor !== null ? (
                        <StatCard
                            label="Tagihan terbuka"
                            value={formatMoney(metrics.outstanding_minor)}
                            hint={`${metrics.overdue_count ?? 0} invoice lewat jatuh tempo`}
                            icon={Wallet}
                            href={`${base}/invoices`}
                        />
                    ) : (
                        <StatCard
                            label="Layanan aktif"
                            value={usage.services}
                            hint={`${usage.members} anggota workspace`}
                            icon={ClipboardList}
                            href={`${base}/services`}
                        />
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
                    <Panel
                        title="Pembayaran terbaru"
                        description="Pembayaran manual yang dicatat tim keuangan."
                        actions={
                            can.finance ? (
                                <Button asChild size="sm" variant="ghost">
                                    <Link href={`${base}/payments`}>
                                        Lihat semua
                                    </Link>
                                </Button>
                            ) : undefined
                        }
                    >
                        {recentPayments.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    icon={ReceiptText}
                                    title="Belum ada pembayaran"
                                    description="Pembayaran akan tampil setelah invoice diterbitkan dan tim mencatat pembayaran manual."
                                />
                            </div>
                        ) : (
                            <div className="divide-y divide-border/70">
                                {recentPayments.map((payment) => (
                                    <div
                                        key={payment.id}
                                        className="flex items-center justify-between gap-3 px-5 py-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">
                                                {payment.reference}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {payment.invoice?.number ?? '—'}{' '}
                                                ·{' '}
                                                {formatDateTime(
                                                    payment.received_at,
                                                )}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="text-sm font-semibold">
                                                {formatMoney(
                                                    payment.amount_minor,
                                                )}
                                            </p>
                                            <StatusBadge
                                                status={payment.status}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Panel>

                    <div className="space-y-6">
                        <Panel title="Kapasitas paket">
                            <div className="space-y-4 p-5">
                                <UsageBar
                                    label="Layanan"
                                    used={usage.services}
                                    limit={usage.service_limit}
                                />
                                <UsageBar
                                    label="Anggota"
                                    used={usage.members}
                                    limit={usage.member_limit}
                                />
                                <Button
                                    asChild
                                    variant="outline"
                                    size="sm"
                                    className="w-full"
                                >
                                    <Link
                                        href={`${base}/settings/subscription`}
                                    >
                                        Lihat paket
                                    </Link>
                                </Button>
                            </div>
                        </Panel>

                        <Panel title="Aktivitas terbaru">
                            {recentActivity.length === 0 ? (
                                <p className="px-5 py-6 text-sm text-muted-foreground">
                                    Belum ada aktivitas.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border/70">
                                    {recentActivity.map((activity) => (
                                        <li
                                            key={activity.id}
                                            className="px-5 py-3"
                                        >
                                            <p className="text-sm">
                                                {activity.action
                                                    .replaceAll('.', ' · ')
                                                    .replaceAll('_', ' ')}
                                            </p>
                                            <p className="mt-0.5 text-xs text-muted-foreground">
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

function UsageBar({
    label,
    used,
    limit,
}: {
    label: string;
    used: number;
    limit: number;
}) {
    const unlimited = limit === -1;
    const percentage = unlimited ? 0 : Math.min(100, (used / limit) * 100);

    return (
        <div>
            <div className="mb-1.5 flex items-center justify-between text-xs">
                <span className="font-medium">{label}</span>
                <span className="text-muted-foreground">
                    {used} / {unlimited ? 'tak terbatas' : limit}
                </span>
            </div>
            <div className="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    className="h-full rounded-full bg-primary"
                    style={{ width: `${unlimited ? 8 : percentage}%` }}
                />
            </div>
        </div>
    );
}

Overview.layout = { breadcrumbs: [{ title: 'Ikhtisar', href: '/dashboard' }] };
