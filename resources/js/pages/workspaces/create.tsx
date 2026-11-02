import { Form, Head, Link } from '@inertiajs/react';

import { PageHeader } from '@/components/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function WorkspaceCreate({
    timezones,
    defaultTimezone,
}: {
    timezones: string[];
    defaultTimezone: string;
}) {
    return (
        <>
            <Head title="Buat workspace" />
            <div className="mx-auto w-full max-w-2xl p-4 sm:p-6">
                <PageHeader
                    eyebrow="Workspace baru"
                    title="Buat workspace"
                    description="Workspace adalah batas data dan penagihan untuk satu bisnis. Anda otomatis menjadi pemilik."
                    actions={
                        <Button asChild variant="outline">
                            <Link href="/workspaces">Batal</Link>
                        </Button>
                    }
                />

                <Form
                    action="/workspaces"
                    method="post"
                    className="mt-8 space-y-5 rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nama bisnis</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoFocus
                                    placeholder="Mis. Ronce Studio"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="tagline">
                                    Tagline publik{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (opsional)
                                    </span>
                                </Label>
                                <Input
                                    id="tagline"
                                    name="tagline"
                                    placeholder="Fotografi & video untuk brand yang tumbuh"
                                />
                                <InputError message={errors.tagline} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    Deskripsi bisnis{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (opsional)
                                    </span>
                                </Label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows={3}
                                    className="min-h-20 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    placeholder="Ceritakan singkat layanan yang Anda tawarkan."
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="timezone">Zona waktu</Label>
                                    <select
                                        id="timezone"
                                        name="timezone"
                                        defaultValue={defaultTimezone}
                                        className="h-9 rounded-md border border-input bg-white px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        {timezones.map((timezone) => (
                                            <option
                                                key={timezone}
                                                value={timezone}
                                            >
                                                {timezone}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.timezone} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="currency">Mata uang</Label>
                                    <select
                                        id="currency"
                                        name="currency"
                                        defaultValue="IDR"
                                        className="h-9 rounded-md border border-input bg-white px-3 text-sm shadow-xs outline-none"
                                    >
                                        <option value="IDR">
                                            IDR — Rupiah
                                        </option>
                                    </select>
                                    <InputError message={errors.currency} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">
                                        Telepon bisnis{' '}
                                        <span className="font-normal text-muted-foreground">
                                            (opsional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="phone"
                                        name="phone"
                                        placeholder="+62 812 3456 7890"
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="address">
                                        Alamat{' '}
                                        <span className="font-normal text-muted-foreground">
                                            (opsional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="address"
                                        name="address"
                                        placeholder="Jakarta Selatan"
                                    />
                                    <InputError message={errors.address} />
                                </div>
                            </div>

                            <div className="rounded-xl bg-secondary/70 p-4 text-sm text-muted-foreground">
                                Anda mendapatkan uji coba 14 hari dengan batas 3
                                layanan dan 3 anggota. Tidak ada tagihan
                                otomatis pada MVP; perubahan paket dilakukan
                                manual.
                            </div>

                            <Button
                                type="submit"
                                disabled={processing}
                                className="w-full sm:w-auto"
                            >
                                Buat workspace
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

WorkspaceCreate.layout = {
    breadcrumbs: [
        { title: 'Workspace', href: '/workspaces' },
        { title: 'Buat', href: '/workspaces/create' },
    ],
};
