<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request, WorkspaceContext $context): Response
    {
        $this->authorize('viewAny', Booking::class);

        $workspace = $context->workspace();

        $query = $workspace->bookings()
            ->with(['customer:id,name,email,phone', 'service', 'job'])
            ->latest('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', $search)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $search));
            });
        }

        $bookings = $query->paginate(20)->withQueryString()->through(fn (Booking $booking) => [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'status' => $booking->status->value,
            'booking_model' => $booking->booking_model->value,
            'local_date' => $booking->local_date?->toDateString(),
            'local_start_time' => $booking->local_start_time,
            'agreed_total_minor' => $booking->agreed_total_minor,
            'currency' => $booking->currency,
            'customer' => $booking->customer ? [
                'name' => $booking->customer->name,
            ] : null,
            'service_snapshot' => $booking->service_snapshot,
        ]);

        return Inertia::render('workspace/bookings/index', [
            'bookings' => $bookings,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'statuses' => collect(BookingStatus::cases())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ]);
    }

    public function show(Request $request, WorkspaceContext $context, string $booking): Response
    {
        $workspace = $context->workspace();
        $record = $workspace->bookings()
            ->with([
                'customer:id,name,email,phone',
                'service:id,name,workspace_id',
                'inquiry:id,reference,workspace_id',
                'quotation:id,reference,total_minor,workspace_id',
                'job:id,reference,status,workspace_id,title',
                'invoices',
                'activityLogs',
            ])
            ->findOrFail($booking);

        $this->authorize('view', $record);

        if (! app(WorkspacePermission::class)->can($request->user('web'), 'booking.update')) {
            $record->setAttribute('internal_notes', null);
        }

        return Inertia::render('workspace/bookings/show', [
            'booking' => $record,
            'allowedTransitions' => collect($record->status->allowedTransitions())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ]);
    }

    public function confirm(
        Request $request,
        WorkspaceContext $context,
        BookingService $bookings,
        string $booking,
    ): RedirectResponse {
        $record = $context->workspace()->bookings()->findOrFail($booking);
        $this->authorize('confirm', $record);

        $bookings->confirm($record, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Booking dikonfirmasi.']);

        return back();
    }

    public function reschedule(
        Request $request,
        WorkspaceContext $context,
        BookingService $bookings,
        string $booking,
    ): RedirectResponse {
        $record = $context->workspace()->bookings()->findOrFail($booking);
        $this->authorize('update', $record);

        $data = $request->validate([
            'local_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'local_end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:local_date'],
            'local_start_time' => ['nullable', 'date_format:H:i'],
            'local_end_time' => ['nullable', 'date_format:H:i', 'after:local_start_time'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $bookings->reschedule(
            $record,
            $data['local_date'],
            $data['local_start_time'] ?? null,
            $data['local_end_time'] ?? null,
            $data['reason'],
            $request->user('web'),
            $data['local_end_date'] ?? null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal booking diperbarui.']);

        return back();
    }

    public function cancel(
        Request $request,
        WorkspaceContext $context,
        BookingService $bookings,
        string $booking,
    ): RedirectResponse {
        $record = $context->workspace()->bookings()->findOrFail($booking);
        $this->authorize('cancel', $record);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $bookings->cancel($record, $data['reason'], $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Booking dibatalkan.']);

        return back();
    }

    public function reject(
        Request $request,
        WorkspaceContext $context,
        BookingService $bookings,
        string $booking,
    ): RedirectResponse {
        $record = $context->workspace()->bookings()->findOrFail($booking);
        $this->authorize('update', $record);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $bookings->reject($record, $data['reason'], $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permintaan booking ditolak.']);

        return back();
    }
}
