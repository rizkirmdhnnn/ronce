import { Head, Link, router, usePage } from '@inertiajs/react';
import { Search, UserRound } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { CurrentWorkspace, Paginated } from '@/types';

type CustomerRow = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    customer_account_id: number | null;
    inquiries_count: number;
    bookings_count: number;
    jobs_count: number;
};

export default function CustomersIndex({
    customers,
    filters,
}: {
    customers: Paginated<CustomerRow>;
    filters: { search: string };
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;

    const apply = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get(
            `${base}/customers`,
            { search: (form.get('search') as string) ?? '' },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Pelanggan" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="CRM"
                    title="Pelanggan"
                    description="Profil pelanggan bersifat khusus workspace ini. Catatan internal tidak pernah dibagikan ke bisnis lain."
                />

                <form
                    onSubmit={apply}
                    className="flex gap-2 rounded-xl border border-border bg-white p-3"
                >
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Cari nama, email, atau telepon"
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                {customers.data.length === 0 ? (
                    <EmptyState
                        icon={UserRound}
                        title="Belum ada pelanggan"
                        description="Profil pelanggan dibuat otomatis saat permintaan masuk, atau dapat muncul dari data historis."
                    />
                ) : (
                    <div className="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                        <div className="divide-y divide-border/70">
                            {customers.data.map((customer) => (
                                <Link
                                    key={customer.id}
                                    href={`${base}/customers/${customer.id}`}
                                    className="flex flex-col gap-2 px-5 py-4 transition hover:bg-muted/40 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {customer.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {customer.email ??
                                                customer.phone ??
                                                'Tanpa kontak'}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                        <span className="rounded-full bg-muted px-2 py-1">
                                            {customer.inquiries_count}{' '}
                                            permintaan
                                        </span>
                                        <span className="rounded-full bg-muted px-2 py-1">
                                            {customer.bookings_count} booking
                                        </span>
                                        <span className="rounded-full bg-muted px-2 py-1">
                                            {customer.jobs_count} pekerjaan
                                        </span>
                                        {customer.customer_account_id && (
                                            <span className="rounded-full bg-[#e6f7f3] px-2 py-1 text-primary">
                                                Akun tertaut
                                            </span>
                                        )}
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                {customers.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm">
                        <p className="text-muted-foreground">
                            {customers.from}–{customers.to} dari{' '}
                            {customers.total}
                        </p>
                        <div className="flex gap-2">
                            {customers.prev_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={customers.prev_page_url}>
                                        Sebelumnya
                                    </Link>
                                </Button>
                            )}
                            {customers.next_page_url && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={customers.next_page_url}>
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

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Pelanggan', href: '/customers' }],
};
