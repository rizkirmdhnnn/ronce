import { Head, router, usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

type Plan = {
    label: string;
    price_minor: number;
    trial_days: number;
    limits: { services: number; members: number };
};

export default function SubscriptionPage({
    subscription,
    plans,
    usage,
}: {
    subscription: {
        plan: string;
        status: string;
        trial_ends_at: string | null;
        current_period_end: string | null;
    };
    plans: Record<string, Plan>;
    usage: {
        services: number;
        members: number;
        service_limit: number;
        member_limit: number;
    };
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const canManage =
        permissions.includes('workspace.subscription.manage') ||
        permissions.includes('*');

    const choose = (plan: string) => {
        if (
            !confirm(
                `Ubah paket ke ${plans[plan]?.label ?? plan}? Pada MVP, penagihan dilakukan manual dan tidak ada pembayaran otomatis.`,
            )
        ) {
            return;
        }
        router.post(
            `${base}/settings/subscription`,
            { plan },
            { preserveScroll: true },
        );
    };

    const orderedPlans = ['STARTER', 'STUDIO', 'BUSINESS'];

    return (
        <>
            <Head title="Paket & tagihan" />
            <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
                <PageHeader
                    eyebrow="Langganan"
                    title="Paket workspace"
                    description="Langganan melekat pada workspace, bukan akun pengguna. Satu pengguna dapat memiliki paket berbeda di workspace berbeda."
                />

                <div className="mt-6 grid gap-4 sm:grid-cols-3">
                    <Panel title="Paket saat ini" className="sm:col-span-1">
                        <div className="space-y-3 p-5 text-sm">
                            <div className="flex items-center gap-2">
                                <span className="text-lg font-semibold">
                                    {subscription.plan}
                                </span>
                                <StatusBadge status={subscription.status} />
                            </div>
                            {subscription.trial_ends_at && (
                                <p className="text-muted-foreground">
                                    Uji coba berakhir{' '}
                                    {formatDate(subscription.trial_ends_at)}
                                </p>
                            )}
                            {subscription.current_period_end && (
                                <p className="text-muted-foreground">
                                    Periode berakhir{' '}
                                    {formatDate(
                                        subscription.current_period_end,
                                    )}
                                </p>
                            )}
                            <p className="text-xs text-muted-foreground">
                                {usage.services} layanan · {usage.members}{' '}
                                anggota terpakai
                            </p>
                        </div>
                    </Panel>

                    <div className="sm:col-span-2">
                        <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            Penagihan MVP bersifat manual. Tidak ada payment
                            gateway yang dipilih atau dikonfigurasi. Perubahan
                            paket tidak menghapus data historis dan tetap
                            diperiksa server-side.
                        </div>
                    </div>
                </div>

                <div className="mt-6 grid gap-4 md:grid-cols-3">
                    {orderedPlans.map((key) => {
                        const plan = plans[key];
                        const active = subscription.plan === key;

                        return (
                            <div
                                key={key}
                                className={`rounded-2xl border bg-white p-5 shadow-sm ${active ? 'border-primary ring-1 ring-primary/20' : 'border-border'}`}
                            >
                                <div className="flex items-center justify-between">
                                    <h2 className="text-lg font-semibold">
                                        {plan.label}
                                    </h2>
                                    {active && (
                                        <CheckCircle2 className="size-5 text-primary" />
                                    )}
                                </div>
                                <p className="mt-2 text-2xl font-semibold">
                                    {formatMoney(plan.price_minor)}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        /bulan
                                    </span>
                                </p>
                                <ul className="mt-4 space-y-2 text-sm text-muted-foreground">
                                    <li>
                                        {plan.limits.services === -1
                                            ? 'Layanan tak terbatas'
                                            : `${plan.limits.services} layanan`}
                                    </li>
                                    <li>
                                        {plan.limits.members === -1
                                            ? 'Anggota tak terbatas'
                                            : `${plan.limits.members} anggota`}
                                    </li>
                                    <li>Booking, pekerjaan, invoice</li>
                                    <li>Customer Hub gratis</li>
                                </ul>
                                <Button
                                    className="mt-5 w-full"
                                    variant={active ? 'outline' : 'default'}
                                    disabled={!canManage || active}
                                    onClick={() => choose(key)}
                                >
                                    {active
                                        ? 'Paket aktif'
                                        : canManage
                                          ? 'Pilih paket'
                                          : 'Hanya pemilik'}
                                </Button>
                            </div>
                        );
                    })}
                </div>

                <div className="mt-6">
                    <Panel title="Batas yang ditegakkan">
                        <div className="grid gap-4 p-5 text-sm sm:grid-cols-2">
                            <div>
                                <p className="font-medium">Layanan</p>
                                <p className="text-muted-foreground">
                                    {usage.services} /{' '}
                                    {usage.service_limit === -1
                                        ? 'tak terbatas'
                                        : usage.service_limit}
                                </p>
                            </div>
                            <div>
                                <p className="font-medium">Anggota</p>
                                <p className="text-muted-foreground">
                                    {usage.members} /{' '}
                                    {usage.member_limit === -1
                                        ? 'tak terbatas'
                                        : usage.member_limit}
                                </p>
                            </div>
                        </div>
                    </Panel>
                </div>
            </div>
        </>
    );
}

SubscriptionPage.layout = {
    breadcrumbs: [{ title: 'Paket', href: '/settings/subscription' }],
};
