import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, Building2, Plus } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import type { WorkspaceSummary } from '@/types';

export default function WorkspacesIndex({
    workspaces,
}: {
    workspaces: WorkspaceSummary[];
}) {
    return (
        <>
            <Head title="Workspace" />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Workspace"
                    title="Bisnis Anda"
                    description="Satu workspace mewakili satu bisnis atau brand. Langganan dan data pelanggan dipisahkan per workspace."
                    actions={
                        <Button asChild>
                            <Link href="/workspaces/create">
                                <Plus className="size-4" /> Workspace baru
                            </Link>
                        </Button>
                    }
                />

                {workspaces.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border bg-white p-10 text-center">
                        <div className="mx-auto flex size-14 items-center justify-center rounded-2xl bg-secondary text-primary">
                            <Building2 className="size-7" />
                        </div>
                        <h2 className="mt-4 text-xl font-semibold">
                            Belum ada workspace
                        </h2>
                        <p className="mx-auto mt-2 max-w-md text-sm text-muted-foreground">
                            Buat workspace pertama untuk mulai mengatur layanan,
                            menerima permintaan, dan mengelola pekerjaan.
                        </p>
                        <Button asChild className="mt-6">
                            <Link href="/workspaces/create">
                                Buat workspace
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {workspaces.map((workspace) => (
                            <Link
                                key={workspace.id}
                                href={`/w/${workspace.slug}/dashboard`}
                                className="group rounded-2xl border border-border bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <span className="flex size-11 items-center justify-center rounded-xl bg-[#142b3a] text-sm font-bold text-white">
                                        {workspace.name
                                            .slice(0, 2)
                                            .toUpperCase()}
                                    </span>
                                    <ArrowUpRight className="size-4 text-muted-foreground transition group-hover:text-primary" />
                                </div>
                                <h2 className="mt-4 text-lg font-semibold">
                                    {workspace.name}
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {workspace.role_label} ·{' '}
                                    {workspace.timezone}
                                </p>
                                <p className="mt-4 text-xs text-muted-foreground">
                                    ronce.app/{workspace.slug}
                                </p>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

WorkspacesIndex.layout = {
    breadcrumbs: [{ title: 'Workspace', href: '/workspaces' }],
};
