import { Head, Link, useForm, usePage } from '@inertiajs/react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

export default function WorkspaceSettings({
    workspace,
    subscription,
    usage,
    timezones,
}: {
    workspace: {
        name: string;
        slug: string;
        description: string | null;
        tagline: string | null;
        email: string | null;
        phone: string | null;
        website: string | null;
        address: string | null;
        timezone: string;
        currency: string;
        brand_color: string;
    };
    subscription: {
        plan: string;
        status: string;
        trial_ends_at: string | null;
        current_period_end: string | null;
    } | null;
    usage: {
        services: number;
        members: number;
        service_limit: number;
        member_limit: number;
    };
    timezones: string[];
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const canUpdate =
        permissions.includes('workspace.update') || permissions.includes('*');
    const canSubscription =
        permissions.includes('workspace.subscription.manage') ||
        permissions.includes('*');

    const form = useForm({
        name: workspace.name,
        description: workspace.description ?? '',
        tagline: workspace.tagline ?? '',
        email: workspace.email ?? '',
        phone: workspace.phone ?? '',
        website: workspace.website ?? '',
        address: workspace.address ?? '',
        timezone: workspace.timezone,
        currency: workspace.currency,
        brand_color: workspace.brand_color,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.patch(`${base}/settings`, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Pengaturan workspace" />
            <div className="mx-auto w-full max-w-5xl p-4 sm:p-6">
                <PageHeader
                    eyebrow="Pengaturan"
                    title="Profil bisnis"
                    description="Informasi ini tampil di halaman publik hanya ketika layanan diterbitkan. Slug publik dijaga stabil saat nama berubah."
                    actions={
                        canSubscription ? (
                            <Button asChild variant="outline">
                                <Link href={`${base}/settings/subscription`}>
                                    Paket & tagihan
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <form onSubmit={submit} className="mt-6 space-y-6">
                    <Panel title="Identitas publik">
                        <div className="grid gap-4 p-5 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Nama bisnis</Label>
                                <Input
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Slug publik</Label>
                                <Input value={workspace.slug} disabled />
                            </div>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label>Tagline</Label>
                                <Input
                                    value={form.data.tagline}
                                    onChange={(event) =>
                                        form.setData(
                                            'tagline',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label>Deskripsi</Label>
                                <textarea
                                    className="min-h-28 rounded-md border border-input px-3 py-2 text-sm"
                                    value={form.data.description}
                                    onChange={(event) =>
                                        form.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Email</Label>
                                <Input
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Telepon</Label>
                                <Input
                                    value={form.data.phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'phone',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Website</Label>
                                <Input
                                    type="url"
                                    value={form.data.website}
                                    onChange={(event) =>
                                        form.setData(
                                            'website',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Warna merek</Label>
                                <div className="flex gap-2">
                                    <input
                                        type="color"
                                        value={form.data.brand_color}
                                        onChange={(event) =>
                                            form.setData(
                                                'brand_color',
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 w-12 rounded-md border border-input"
                                    />
                                    <Input
                                        value={form.data.brand_color}
                                        onChange={(event) =>
                                            form.setData(
                                                'brand_color',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                            </div>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label>Alamat</Label>
                                <textarea
                                    className="min-h-20 rounded-md border border-input px-3 py-2 text-sm"
                                    value={form.data.address}
                                    onChange={(event) =>
                                        form.setData(
                                            'address',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                    </Panel>

                    <Panel title="Lokalisasi">
                        <div className="grid gap-4 p-5 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Zona waktu</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.timezone}
                                    onChange={(event) =>
                                        form.setData(
                                            'timezone',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {timezones.map((timezone) => (
                                        <option key={timezone} value={timezone}>
                                            {timezone}
                                        </option>
                                    ))}
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    Tanggal dan slot ditampilkan dalam zona
                                    waktu ini. Timestamp disimpan UTC.
                                </p>
                            </div>
                            <div className="grid gap-2">
                                <Label>Mata uang</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.currency}
                                    onChange={(event) =>
                                        form.setData(
                                            'currency',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="IDR">IDR — Rupiah</option>
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    MVP mengaktifkan IDR; struktur data
                                    menyimpan kode mata uang per catatan.
                                </p>
                            </div>
                        </div>
                    </Panel>

                    {canUpdate && (
                        <Button type="submit" disabled={form.processing}>
                            Simpan pengaturan
                        </Button>
                    )}
                </form>

                <div className="mt-6 grid gap-4 sm:grid-cols-2">
                    <Panel title="Kapasitas paket">
                        <div className="space-y-2 p-5 text-sm">
                            <p>
                                <span className="font-medium">
                                    {subscription?.plan ?? 'TRIAL'}
                                </span>{' '}
                                · {subscription?.status ?? 'TRIAL'}
                            </p>
                            <p className="text-muted-foreground">
                                {usage.services} /{' '}
                                {usage.service_limit === -1
                                    ? '∞'
                                    : usage.service_limit}{' '}
                                layanan · {usage.members} /{' '}
                                {usage.member_limit === -1
                                    ? '∞'
                                    : usage.member_limit}{' '}
                                anggota
                            </p>
                            {subscription?.trial_ends_at && (
                                <p className="text-xs text-muted-foreground">
                                    Uji coba berakhir{' '}
                                    {formatDate(subscription.trial_ends_at)}
                                </p>
                            )}
                            {canSubscription && (
                                <Button asChild size="sm" variant="outline">
                                    <Link
                                        href={`${base}/settings/subscription`}
                                    >
                                        Ubah paket
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </Panel>
                    <Panel title="Info teknis">
                        <div className="space-y-2 p-5 text-xs text-muted-foreground">
                            <p>
                                ID workspace: <code>{currentWorkspace.id}</code>
                            </p>
                            <p>Peran Anda: {currentWorkspace.role_label}</p>
                            <p>
                                Semua query workspace discoping server-side.
                                Perubahan langsung ke ID dari browser tidak
                                melewati otorisasi.
                            </p>
                        </div>
                    </Panel>
                </div>
            </div>
        </>
    );
}

WorkspaceSettings.layout = {
    breadcrumbs: [{ title: 'Pengaturan', href: '/settings' }],
};
