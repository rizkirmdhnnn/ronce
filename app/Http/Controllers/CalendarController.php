<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
    ): Response {
        abort_unless($permissions->can($request->user('web'), 'calendar.view'), 403);

        $workspace = $context->workspace();
        $timezone = $workspace->timezone;

        $month = $request->string('month')->toString() ?: CarbonImmutable::now($timezone)->format('Y-m');

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) {
            $month = CarbonImmutable::now($timezone)->format('Y-m');
        }

        $monthStart = CarbonImmutable::parse($month.'-01', $timezone)->startOfMonth();
        $monthEnd = $monthStart->endOfMonth();

        $query = $workspace->bookings()
            ->with(['customer', 'job.activeAssignments'])
            ->whereIn('status', ['PENDING_REVIEW', 'AWAITING_CUSTOMER', 'PENDING_PAYMENT', 'CONFIRMED', 'RESCHEDULE_REQUESTED'])
            ->where(function ($builder) use ($monthStart, $monthEnd) {
                $builder->whereBetween('local_date', [
                    $monthStart->toDateString(),
                    $monthEnd->toDateString(),
                ])->orWhere(function ($inner) use ($monthStart, $monthEnd) {
                    $inner->whereNotNull('start_at')
                        ->whereBetween('start_at', [$monthStart->utc(), $monthEnd->utc()]);
                });
            })
            ->orderBy('start_at')
            ->orderBy('local_date');

        if (! $permissions->can($request->user('web'), 'job.view.all')) {
            $membership = $context->membership();
            $query->whereHas('job.activeAssignments', fn ($builder) => $builder->where('workspace_membership_id', $membership->id));
        }

        $bookings = $query->get()->map(fn (Booking $booking) => [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'service' => $booking->service_snapshot['name'] ?? 'Layanan',
            'customer' => $booking->customer?->name,
            'status' => $booking->status->value,
            'status_label' => $booking->status->label(),
            'date' => $booking->local_date?->toDateString(),
            'start_time' => $booking->local_start_time,
            'end_time' => $booking->local_end_time,
            'model' => $booking->booking_model->value,
        ]);

        $days = [];

        for ($day = $monthStart->copy(); $day->lte($monthEnd); $day = $day->addDay()) {
            $date = $day->toDateString();
            $days[] = [
                'date' => $date,
                'day' => (int) $day->format('j'),
                'is_today' => $date === CarbonImmutable::now($timezone)->toDateString(),
                'bookings' => $bookings->where('date', $date)->values(),
            ];
        }

        $previous = $monthStart->subMonth()->format('Y-m');
        $next = $monthStart->addMonth()->format('Y-m');
        $monthNames = [
            'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
            'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
            'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
            'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
        ];

        return Inertia::render('workspace/calendar/index', [
            'month' => $month,
            'monthLabel' => $monthNames[$monthStart->format('F')].' '.$monthStart->format('Y'),
            'days' => $days,
            'previous' => $previous,
            'next' => $next,
            'timezone' => $timezone,
        ]);
    }
}
