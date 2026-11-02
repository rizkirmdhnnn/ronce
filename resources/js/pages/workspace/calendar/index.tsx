import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import type { CurrentWorkspace } from '@/types';

type CalendarBooking = {
    id: number;
    reference: string;
    service: string;
    customer: string | null;
    status: string;
    status_label: string;
    date: string | null;
    start_time: string | null;
    end_time: string | null;
    model: string;
};

const weekdays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

export default function CalendarPage({
    monthLabel,
    days,
    previous,
    next,
    timezone,
}: {
    month: string;
    monthLabel: string;
    days: Array<{
        date: string;
        day: number;
        is_today: boolean;
        bookings: CalendarBooking[];
    }>;
    previous: string;
    next: string;
    timezone: string;
}) {
    const { currentWorkspace } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
    };
    const base = `/w/${currentWorkspace.slug}`;
    const firstWeekday = days.length
        ? new Date(`${days[0].date}T00:00:00`).getDay()
        : 0;

    const changeMonth = (value: string) =>
        router.get(
            `${base}/calendar`,
            { month: value },
            { preserveState: true },
        );

    return (
        <>
            <Head title="Kalender" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Jadwal"
                    title="Kalender"
                    description={`Jadwal ditampilkan dalam zona waktu ${timezone}. Booking pending dan terkonfirmasi terlihat agar benturan dapat dihindari.`}
                    actions={
                        <div className="flex items-center gap-2">
                            <Button
                                variant="outline"
                                size="icon"
                                onClick={() => changeMonth(previous)}
                            >
                                <ChevronLeft className="size-4" />
                            </Button>
                            <span className="min-w-36 text-center text-sm font-medium capitalize">
                                {monthLabel}
                            </span>
                            <Button
                                variant="outline"
                                size="icon"
                                onClick={() => changeMonth(next)}
                            >
                                <ChevronRight className="size-4" />
                            </Button>
                        </div>
                    }
                />

                <div className="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                    <div className="grid grid-cols-7 border-b border-border/70 bg-muted/40">
                        {weekdays.map((day) => (
                            <div
                                key={day}
                                className="px-2 py-2 text-center text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                {day}
                            </div>
                        ))}
                    </div>
                    <div className="grid grid-cols-7">
                        {Array.from({ length: firstWeekday }).map(
                            (_, index) => (
                                <div
                                    key={`blank-${index}`}
                                    className="min-h-24 border-r border-b border-border/60 bg-muted/20"
                                />
                            ),
                        )}
                        {days.map((day) => (
                            <div
                                key={day.date}
                                className={`min-h-24 border-r border-b border-border/60 p-1.5 ${day.is_today ? 'bg-[#e6f7f3]' : ''}`}
                            >
                                <div className="mb-1 flex items-center justify-between px-1">
                                    <span
                                        className={`text-xs font-medium ${day.is_today ? 'text-primary' : 'text-muted-foreground'}`}
                                    >
                                        {day.day}
                                    </span>
                                </div>
                                <div className="space-y-1">
                                    {day.bookings.slice(0, 3).map((booking) => (
                                        <Link
                                            key={booking.id}
                                            href={`${base}/bookings/${booking.id}`}
                                            className="block rounded-md border border-border bg-white px-1.5 py-1 text-[10px] leading-tight shadow-sm hover:border-primary/40"
                                            title={`${booking.service} · ${booking.customer ?? ''}`}
                                        >
                                            <span className="block font-medium">
                                                {booking.start_time ?? 'Acara'}
                                            </span>
                                            <span className="block truncate text-muted-foreground">
                                                {booking.service}
                                            </span>
                                        </Link>
                                    ))}
                                    {day.bookings.length > 3 && (
                                        <p className="px-1 text-[10px] text-muted-foreground">
                                            +{day.bookings.length - 3} lagi
                                        </p>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                    <span className="font-medium text-foreground">
                        Legenda:
                    </span>
                    <StatusBadge status="PENDING_REVIEW" />
                    <StatusBadge status="CONFIRMED" />
                    <span>Klik booking untuk membuka detail.</span>
                </div>
            </div>
        </>
    );
}

CalendarPage.layout = {
    breadcrumbs: [{ title: 'Kalender', href: '/calendar' }],
};
