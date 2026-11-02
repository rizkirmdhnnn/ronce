<?php

namespace App\Services;

use App\Enums\BookingModel;
use App\Enums\BookingStatus;
use App\Enums\InquiryStatus;
use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        protected AvailabilityService $availability,
        protected ActivityLogger $activity,
        protected OutboxService $outbox,
    ) {}

    public function confirm(Booking $booking, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $actor) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $booking->status->canTransitionTo(BookingStatus::Confirmed)) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini tidak dapat dikonfirmasi dari status saat ini.',
                ]);
            }

            if ($booking->booking_model === BookingModel::Appointment && $booking->start_at && $booking->end_at) {
                $conflict = $this->availability->hasConflict(
                    $booking->workspace,
                    CarbonImmutable::instance($booking->start_at)->utc(),
                    CarbonImmutable::instance($booking->end_at)->utc(),
                    $booking->id,
                );

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'booking' => 'Jadwal ini bertabrakan dengan booking yang sudah terkonfirmasi.',
                    ]);
                }
            }

            try {
                $booking->update([
                    'status' => BookingStatus::Confirmed,
                    'confirmed_at' => now(),
                    'cancelled_at' => null,
                    'cancel_reason' => null,
                ]);
            } catch (QueryException $exception) {
                if ($exception->getCode() === '23P01' || str_contains($exception->getMessage(), 'bookings_no_overlap')) {
                    throw ValidationException::withMessages([
                        'booking' => 'Jadwal ini bertabrakan dengan booking yang sudah terkonfirmasi.',
                    ]);
                }

                throw $exception;
            }

            if ($booking->inquiry) {
                $booking->inquiry->update(['status' => InquiryStatus::Converted]);
            }

            $this->activity->log($booking->workspace, 'booking.confirmed', $booking, [
                'reference' => $booking->reference,
                'local_date' => $booking->local_date?->toDateString(),
                'local_start_time' => $booking->local_start_time,
            ], $actor);

            $this->outbox->queue($booking->workspace, 'booking.confirmed', $booking->customer?->email, [
                'booking_reference' => $booking->reference,
                'service' => $booking->service_snapshot['name'] ?? null,
            ]);

            return $booking->fresh(['customer', 'inquiry', 'job']);
        }, 3);
    }

    public function reschedule(
        Booking $booking,
        string $date,
        ?string $startTime,
        ?string $endTime,
        string $reason,
        User $actor,
        ?string $endDate = null,
    ): Booking {
        return DB::transaction(function () use ($booking, $date, $startTime, $endTime, $reason, $actor, $endDate) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Rejected, BookingStatus::Completed], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking yang sudah selesai atau dibatalkan tidak dapat dijadwal ulang.',
                ]);
            }

            $previous = [
                'local_date' => $booking->local_date?->toDateString(),
                'local_end_date' => $booking->local_end_date?->toDateString(),
                'local_start_time' => $booking->local_start_time,
                'local_end_time' => $booking->local_end_time,
                'reason' => $reason,
                'changed_at' => now()->toIso8601String(),
            ];

            $updates = [
                'rescheduled_from' => $previous,
                'local_date' => $date,
                'local_start_time' => $startTime,
                'local_end_time' => $endTime,
                'cancel_reason' => null,
            ];

            if ($booking->booking_model === BookingModel::Appointment) {
                if ($startTime === null) {
                    throw ValidationException::withMessages([
                        'requested_start_time' => 'Waktu mulai wajib diisi.',
                    ]);
                }

                $slot = $this->availability->resolveAppointment(
                    $booking->service ?? $booking->load('service')->service,
                    $date,
                    $startTime,
                    $booking->id,
                );

                $updates = array_merge($updates, [
                    'start_at' => $slot['start_at'],
                    'end_at' => $slot['end_at'],
                    'local_date' => $slot['local_date'],
                    'local_start_time' => $slot['local_start_time'],
                    'local_end_time' => $slot['local_end_time'],
                ]);
            } else {
                $updates['start_at'] = null;
                $updates['end_at'] = null;

                // Event bookings keep an optional end date. Keep it coherent
                // with the new start date instead of leaving a stale range.
                $updates['local_end_date'] = $endDate !== null && $endDate >= $date
                    ? $endDate
                    : $date;
            }

            $booking->update($updates);

            if ($booking->status === BookingStatus::RescheduleRequested) {
                $booking->update(['status' => BookingStatus::Confirmed, 'confirmed_at' => now()]);
            }

            $this->activity->log($booking->workspace, 'booking.rescheduled', $booking, [
                'reference' => $booking->reference,
                'previous' => $previous,
                'new_date' => $date,
                'new_start_time' => $startTime,
                'reason' => $reason,
            ], $actor);

            $this->outbox->queue($booking->workspace, 'booking.rescheduled', $booking->customer?->email, [
                'booking_reference' => $booking->reference,
                'local_date' => $date,
                'local_start_time' => $startTime,
            ]);

            return $booking->fresh();
        }, 3);
    }

    public function cancel(Booking $booking, string $reason, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $actor) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $booking->status->canTransitionTo(BookingStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini tidak dapat dibatalkan dari status saat ini.',
                ]);
            }

            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            $this->activity->log($booking->workspace, 'booking.cancelled', $booking, [
                'reference' => $booking->reference,
                'reason' => $reason,
            ], $actor);

            $this->outbox->queue($booking->workspace, 'booking.cancelled', $booking->customer?->email, [
                'booking_reference' => $booking->reference,
                'reason' => $reason,
            ]);

            return $booking->fresh();
        }, 3);
    }

    public function reject(Booking $booking, string $reason, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $actor) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $booking->status->canTransitionTo(BookingStatus::Rejected)) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini tidak dapat ditolak dari status saat ini.',
                ]);
            }

            $booking->update([
                'status' => BookingStatus::Rejected,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            if ($booking->inquiry) {
                $booking->inquiry->update(['status' => InquiryStatus::Rejected]);
            }

            $this->activity->log($booking->workspace, 'booking.rejected', $booking, [
                'reference' => $booking->reference,
                'reason' => $reason,
            ], $actor);

            return $booking->fresh();
        }, 3);
    }

    protected function isConflict(QueryException $exception): bool
    {
        return $exception->getCode() === '23P01';
    }
}
