<?php

namespace App\Services;

use App\Enums\BookingModel;
use App\Enums\ServiceStatus;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    /**
     * Return bookable start times for a local date in the workspace timezone.
     *
     * @return array<int, array{time: string, label: string}>
     */
    public function slotsFor(Service $service, string $date, ?int $excludeBookingId = null): array
    {
        if ($service->booking_model !== BookingModel::Appointment) {
            return [];
        }

        $workspace = $service->workspace;
        $timezone = $workspace->timezone;
        $localDate = CarbonImmutable::parse($date, $timezone)->startOfDay();

        if ($localDate->isBefore(now($timezone)->startOfDay())) {
            return [];
        }

        if (! $this->withinHorizon($service, $localDate)) {
            return [];
        }

        $exception = $service->availabilityExceptions()->whereDate('date', $localDate)->first();

        if ($exception?->is_closed) {
            return [];
        }

        $ranges = [];

        if ($exception && $exception->start_time && $exception->end_time) {
            $ranges[] = [$exception->start_time, $exception->end_time];
        } else {
            $rules = $service->availabilityRules()
                ->where('day_of_week', $localDate->dayOfWeek)
                ->where('is_active', true)
                ->get();

            foreach ($rules as $rule) {
                $ranges[] = [$rule->start_time, $rule->end_time];
            }
        }

        if ($ranges === []) {
            return [];
        }

        $slotInterval = max(15, (int) $service->slot_interval_minutes);
        $duration = max(15, (int) $service->duration_minutes);
        $leadTime = now()->addHours((int) $service->min_lead_time_hours);
        $slots = [];

        foreach ($ranges as [$start, $end]) {
            $rangeStart = CarbonImmutable::parse($localDate->format('Y-m-d').' '.$this->normaliseTime($start), $timezone);
            $rangeEnd = CarbonImmutable::parse($localDate->format('Y-m-d').' '.$this->normaliseTime($end), $timezone);

            for ($cursor = $rangeStart; $cursor->addMinutes($duration)->lte($rangeEnd); $cursor = $cursor->addMinutes($slotInterval)) {
                if ($cursor->lt($leadTime)) {
                    continue;
                }

                $slotEnd = $cursor->addMinutes($duration + (int) $service->buffer_after_minutes);

                if ($this->hasConflict($workspace, $cursor->utc(), $slotEnd->utc(), $excludeBookingId)) {
                    continue;
                }

                $slots[] = [
                    'time' => $cursor->format('H:i'),
                    'label' => $cursor->format('H:i'),
                ];
            }
        }

        usort($slots, fn ($a, $b) => strcmp($a['time'], $b['time']));

        return $slots;
    }

    /**
     * Revalidate a requested appointment slot and return UTC boundaries plus
     * business-local date/time intent.
     *
     * @return array{start_at: CarbonImmutable, end_at: CarbonImmutable, local_date: string, local_start_time: string, local_end_time: string, timezone: string}
     */
    public function resolveAppointment(Service $service, string $date, string $time, ?int $excludeBookingId = null): array
    {
        if ($service->booking_model !== BookingModel::Appointment) {
            throw ValidationException::withMessages([
                'requested_date' => 'Layanan ini bukan layanan janji temu.',
            ]);
        }

        $workspace = $service->workspace;
        $timezone = $workspace->timezone;
        $time = $this->normaliseTime($time);
        $localDate = CarbonImmutable::parse($date, $timezone)->startOfDay();

        if ($localDate->isBefore(now($timezone)->startOfDay())) {
            throw ValidationException::withMessages([
                'requested_date' => 'Tanggal yang dipilih sudah lewat.',
            ]);
        }

        if (! $this->withinHorizon($service, $localDate)) {
            throw ValidationException::withMessages([
                'requested_date' => 'Tanggal berada di luar periode pemesanan yang tersedia.',
            ]);
        }

        $slot = collect($this->slotsFor($service, $date, $excludeBookingId))->firstWhere('time', $time);

        if ($slot === null) {
            throw ValidationException::withMessages([
                'requested_start_time' => 'Jadwal yang dipilih sudah tidak tersedia. Silakan pilih waktu lain.',
            ]);
        }

        $start = CarbonImmutable::parse($localDate->format('Y-m-d').' '.$time, $timezone);
        $end = $start->addMinutes((int) $service->duration_minutes);
        $conflictEnd = $end->addMinutes((int) $service->buffer_after_minutes);

        if ($this->hasConflict($workspace, $start->utc(), $conflictEnd->utc(), $excludeBookingId)) {
            throw ValidationException::withMessages([
                'requested_start_time' => 'Jadwal tersebut baru saja dipesan pelanggan lain. Silakan pilih waktu lain.',
            ]);
        }

        return [
            'start_at' => $start->utc(),
            'end_at' => $conflictEnd->utc(),
            'local_date' => $localDate->format('Y-m-d'),
            'local_start_time' => $time,
            'local_end_time' => $end->format('H:i'),
            'timezone' => $timezone,
        ];
    }

    public function assertEventDateAvailable(Service $service, string $date): void
    {
        $workspace = $service->workspace;
        $localDate = CarbonImmutable::parse($date, $workspace->timezone)->startOfDay();

        if ($localDate->isBefore(now($workspace->timezone)->startOfDay())) {
            throw ValidationException::withMessages([
                'requested_date' => 'Tanggal acara sudah lewat.',
            ]);
        }

        if (! $this->withinHorizon($service, $localDate)) {
            throw ValidationException::withMessages([
                'requested_date' => 'Tanggal berada di luar periode pemesanan yang tersedia.',
            ]);
        }

        $closed = $service->availabilityExceptions()
            ->whereDate('date', $localDate)
            ->where('is_closed', true)
            ->exists();

        if ($closed) {
            throw ValidationException::withMessages([
                'requested_date' => 'Tanggal tersebut tidak tersedia untuk layanan ini.',
            ]);
        }
    }

    public function hasConflict(
        Workspace $workspace,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?int $excludeBookingId = null,
    ): bool {
        return Booking::query()
            ->where('workspace_id', $workspace->id)
            ->where('status', 'CONFIRMED')
            ->whereNotNull('start_at')
            ->whereNotNull('end_at')
            ->when($excludeBookingId, fn ($query) => $query->where('id', '!=', $excludeBookingId))
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();
    }

    protected function withinHorizon(Service $service, CarbonImmutable $localDate): bool
    {
        $max = now($service->workspace->timezone)->addDays((int) $service->max_booking_days_ahead);

        return $localDate->lte($max);
    }

    protected function normaliseTime(string $time): string
    {
        return substr($time, 0, 5);
    }

    public function isPublished(Service $service): bool
    {
        return $service->status === ServiceStatus::Published && $service->is_public;
    }
}
