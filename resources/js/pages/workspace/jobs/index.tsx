import { Head, Link, router, usePage } from '@inertiajs/react';
import { BriefcaseBusiness, Search } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateShort } from '@/lib/format';
import type { CurrentWorkspace, Paginated } from '@/types';

type JobRow = {
    id: number;
    reference: string;
    title: string;
    status: string;
    status_label: string;
    due_date: string | null;
    customer_name: string | null;
    booking_reference: string | null;
    assignee_count: number;
};

export default function JobsIndex({
    jobs,
    filters,
    statuses,
    scope,
}: {
    jobs: Paginated<JobRow>;
    filters: { status: string; search: string };
    statuses: Array<{ value: string; label: string }>;
    scope: 'all' | 'assigned';
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    const apply = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get(
            `${base}/jobs`,
            {
                search: (form.get('search') as string) ?? '',
                status: (form.get('status') as string) ?? '',
            },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Pekerjaan" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow={
                        scope === 'assigned'
                            ? 'Ditugaskan kepada Anda'
                            : 'Operasional'
                    }
                    title="Pekerjaan"
                    description="Eksekusi pekerjaan terpisah dari booking dan pembayaran. Pekerjaan dapat selesai meskipun tagihan belum lunas."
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
                            placeholder="Cari referensi atau judul"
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

                {jobs.data.length === 0 ? (
                    <EmptyState
                        icon={BriefcaseBusiness}
                        title={
                            scope === 'assigned'
                                ? 'Belum ada pekerjaan yang ditugaskan'
                                : 'Belum ada pekerjaan'
                        }
                        description={
                            scope === 'assigned'
                                ? 'Pekerjaan akan muncul di sini setelah manajer menugaskan Anda.'
                                : 'Buat pekerjaan dari booking yang sudah dikonfirmasi.'
                        }
                    />
                ) : (
                    <div className="grid gap-3 sm:grid-cols-2">
                        {jobs.data.map((job) => (
                            <Link
                                key={job.id}
                                href={`${base}/jobs/${job.id}`}
                                className="rounded-xl border border-border bg-white p-5 shadow-sm transition hover:border-primary/40 hover:shadow-md"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            {job.reference}
                                        </p>
                                        <h2 className="mt-1 font-semibold">
                                            {job.title}
                                        </h2>
                                    </div>
                                    <StatusBadge
                                        status={job.status}
                                        label={job.status_label}
                                    />
                                </div>
                                <div className="mt-4 grid grid-cols-2 gap-3 text-xs text-muted-foreground">
                                    <div>
                                        <p className="font-medium text-foreground">
                                            {job.customer_name ?? '—'}
                                        </p>
                                        <p>Pelanggan</p>
                                    </div>
                                    <div>
                                        <p className="font-medium text-foreground">
                                            {formatDateShort(job.due_date)}
                                        </p>
                                        <p>Tenggat</p>
                                    </div>
                                </div>
                                {job.assignee_count > 0 && (
                                    <p className="mt-3 text-xs text-muted-foreground">
                                        {job.assignee_count} anggota ditugaskan
                                    </p>
                                )}
                            </Link>
                        ))}
                    </div>
                )}

                {jobs.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm">
                        <p className="text-muted-foreground">
                            {jobs.from}–{jobs.to} dari {jobs.total}
                        </p>
                        <div className="flex gap-2">
                            {jobs.prev_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={jobs.prev_page_url}>
                                        Sebelumnya
                                    </Link>
                                </Button>
                            )}
                            {jobs.next_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={jobs.next_page_url}>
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

JobsIndex.layout = { breadcrumbs: [{ title: 'Pekerjaan', href: '/jobs' }] };
