import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, ShieldCheck } from 'lucide-react';

export default function PublicBusiness({
    business,
    services,
}: {
    business: {
        name: string;
        slug: string;
        tagline: string | null;
        description: string | null;
        email: string | null;
        phone: string | null;
        website: string | null;
        address: string | null;
        brand_color: string;
    };
    services: Array<{
        id: number;
        name: string;
        slug: string;
        description: string | null;
        category: string | null;
        booking_model: string;
        booking_model_label: string;
        price_label: string;
        duration_minutes: number;
        packages: Array<{ name: string; price_minor: number }>;
    }>;
}) {
    return (
        <>
            <Head title={`${business.name} — Booking`} />
            <div className="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
                <div
                    className="rounded-3xl border border-white/10 px-6 py-10 text-white shadow-sm sm:px-10"
                    style={{
                        backgroundColor: business.brand_color || '#142b3a',
                    }}
                >
                    <p className="text-xs tracking-[0.2em] text-white/60 uppercase">
                        {business.address ?? 'Layanan profesional'}
                    </p>
                    <h1 className="mt-3 text-3xl font-semibold tracking-tight sm:text-5xl">
                        {business.name}
                    </h1>
                    {business.tagline && (
                        <p className="mt-3 max-w-2xl text-lg text-white/80">
                            {business.tagline}
                        </p>
                    )}
                    {business.description && (
                        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-white/70">
                            {business.description}
                        </p>
                    )}
                    <div className="mt-6 flex flex-wrap gap-3 text-xs text-white/70">
                        {business.phone && <span>{business.phone}</span>}
                        {business.email && <span>{business.email}</span>}
                        {business.website && (
                            <a
                                href={business.website}
                                target="_blank"
                                rel="noreferrer"
                                className="underline"
                            >
                                {business.website}
                            </a>
                        )}
                    </div>
                </div>

                <div className="mt-8 flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-3 text-sm text-muted-foreground">
                    <ShieldCheck className="size-4 shrink-0 text-primary" />
                    Ajukan permintaan tanpa membuat akun. Anda akan menerima
                    tautan akses aman untuk memantau status.
                </div>

                <section className="mt-8">
                    <div className="flex items-end justify-between gap-3">
                        <div>
                            <p className="text-xs font-semibold tracking-[0.16em] text-primary uppercase">
                                Layanan
                            </p>
                            <h2 className="mt-1 text-2xl font-semibold">
                                Pilih layanan
                            </h2>
                        </div>
                    </div>

                    {services.length === 0 ? (
                        <div className="mt-6 rounded-2xl border border-dashed border-border bg-white p-8 text-center text-sm text-muted-foreground">
                            Belum ada layanan publik yang tersedia.
                        </div>
                    ) : (
                        <div className="mt-5 grid gap-4 sm:grid-cols-2">
                            {services.map((service) => (
                                <Link
                                    key={service.id}
                                    href={`/b/${business.slug}/s/${service.slug}`}
                                    className="group flex flex-col rounded-2xl border border-border bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="text-xs text-muted-foreground">
                                                {service.category ??
                                                    service.booking_model_label}
                                            </p>
                                            <h3 className="mt-1 text-lg font-semibold">
                                                {service.name}
                                            </h3>
                                        </div>
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary">
                                            <CalendarDays className="size-4" />
                                        </span>
                                    </div>
                                    {service.description && (
                                        <p className="mt-2 line-clamp-3 text-sm text-muted-foreground">
                                            {service.description}
                                        </p>
                                    )}
                                    <div className="mt-4 flex items-center justify-between border-t border-border/70 pt-3 text-sm">
                                        <div>
                                            <p className="font-semibold">
                                                {service.price_label}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {service.duration_minutes} menit
                                                · {service.booking_model_label}
                                            </p>
                                        </div>
                                        <ArrowRight className="size-4 text-primary transition group-hover:translate-x-0.5" />
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}
