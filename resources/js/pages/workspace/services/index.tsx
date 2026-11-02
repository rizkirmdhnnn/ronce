import { Head, Link, router, usePage } from '@inertiajs/react';
import { ExternalLink, Plus, Sparkles } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

type ServiceRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    status: string;
    booking_model: string;
    price_display_mode: string;
    base_price_minor: number;
    duration_minutes: number;
    inquiries_count: number;
    bookings_count: number;
};

export default function ServicesIndex({
    services,
    usage,
}: {
    services: ServiceRow[];
    usage: {
        services: number;
        service_limit: number;
    };
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const canManage =
        permissions.includes('service.manage') || permissions.includes('*');
    const canPublish =
        permissions.includes('service.publish') || permissions.includes('*');

    const action = (service: ServiceRow, path: string, message: string) => {
        if (!confirm(message)) return;
        router.post(
            `${base}/services/${service.id}/${path}`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Layanan" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Katalog"
                    title="Layanan"
                    description="Setiap layanan memilih satu model booking. Harga dan label disalin ke permintaan, penawaran, dan booking historis."
                    actions={
                        canManage ? (
                            <Button asChild>
                                <Link href={`${base}/services/create`}>
                                    <Plus className="size-4" /> Layanan baru
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <div className="rounded-xl border border-border bg-white p-4 text-sm">
                    <span className="font-medium">
                        {usage.services} /{' '}
                        {usage.service_limit === -1
                            ? 'tak terbatas'
                            : usage.service_limit}
                    </span>{' '}
                    layanan digunakan pada paket ini.
                </div>

                {services.length === 0 ? (
                    <EmptyState
                        icon={Sparkles}
                        title="Belum ada layanan"
                        description="Buat layanan pertama, pilih model booking, lalu terbitkan halaman publiknya."
                        action={
                            canManage ? (
                                <Button asChild>
                                    <Link href={`${base}/services/create`}>
                                        Buat layanan
                                    </Link>
                                </Button>
                            ) : undefined
                        }
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {services.map((service) => (
                            <div
                                key={service.id}
                                className="rounded-xl border border-border bg-white p-5 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            {service.category ?? 'Layanan'}
                                        </p>
                                        <h2 className="mt-1 text-lg font-semibold">
                                            {service.name}
                                        </h2>
                                    </div>
                                    <StatusBadge status={service.status} />
                                </div>
                                <p className="mt-2 line-clamp-2 text-sm text-muted-foreground">
                                    {service.description ??
                                        'Belum ada deskripsi publik.'}
                                </p>
                                <div className="mt-4 flex flex-wrap gap-2 text-xs">
                                    <span className="rounded-full bg-muted px-2 py-1">
                                        {service.booking_model.replaceAll(
                                            '_',
                                            ' ',
                                        )}
                                    </span>
                                    <span className="rounded-full bg-muted px-2 py-1">
                                        {service.duration_minutes} menit
                                    </span>
                                    <span className="rounded-full bg-muted px-2 py-1">
                                        {formatMoney(service.base_price_minor)}
                                    </span>
                                </div>
                                <div className="mt-3 text-xs text-muted-foreground">
                                    {service.inquiries_count} permintaan ·{' '}
                                    {service.bookings_count} booking
                                </div>
                                <div className="mt-5 flex flex-wrap gap-2">
                                    {canManage && (
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={`${base}/services/${service.id}/edit`}
                                            >
                                                Kelola
                                            </Link>
                                        </Button>
                                    )}
                                    {service.status === 'PUBLISHED' && (
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="ghost"
                                        >
                                            <a
                                                href={`/b/${currentWorkspace.slug}/s/${service.slug}`}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <ExternalLink className="size-4" />
                                                Halaman publik
                                            </a>
                                        </Button>
                                    )}
                                    {canPublish &&
                                        service.status !== 'PUBLISHED' &&
                                        service.status !== 'ARCHIVED' && (
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    action(
                                                        service,
                                                        'publish',
                                                        'Terbitkan layanan ini ke halaman publik?',
                                                    )
                                                }
                                            >
                                                Terbitkan
                                            </Button>
                                        )}
                                    {canPublish &&
                                        service.status === 'PUBLISHED' && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    action(
                                                        service,
                                                        'unpublish',
                                                        'Tarik layanan ini dari halaman publik?',
                                                    )
                                                }
                                            >
                                                Tarik
                                            </Button>
                                        )}
                                    {canManage &&
                                        service.status !== 'ARCHIVED' && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    action(
                                                        service,
                                                        'archive',
                                                        'Arsipkan layanan ini? Booking historis tetap tersimpan.',
                                                    )
                                                }
                                            >
                                                Arsipkan
                                            </Button>
                                        )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ServicesIndex.layout = {
    breadcrumbs: [{ title: 'Layanan', href: '/services' }],
};
