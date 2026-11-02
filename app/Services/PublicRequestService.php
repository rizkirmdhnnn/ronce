<?php

namespace App\Services;

use App\Enums\BookingModel;
use App\Enums\BookingStatus;
use App\Enums\FormFieldType;
use App\Enums\InquiryStatus;
use App\Enums\ServiceStatus;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\ServiceAddon;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicRequestService
{
    public function __construct(
        protected AvailabilityService $availability,
        protected SequenceService $sequences,
        protected SecureAccessService $tokens,
        protected ActivityLogger $activity,
        protected OutboxService $outbox,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{inquiry: Inquiry, token: string, url: string, expires_at: CarbonImmutable, replayed: bool}
     */
    public function submit(Service $service, array $data, ?User $actor = null): array
    {
        if ($service->status !== ServiceStatus::Published || ! $service->is_public) {
            abort(404);
        }

        $service->loadMissing(['workspace', 'packages', 'addons', 'formFields']);
        $workspace = $service->workspace;

        if (! $workspace->isActive()) {
            throw ValidationException::withMessages([
                'service' => 'Bisnis ini sedang tidak menerima permintaan baru.',
            ]);
        }

        $this->validatePayload($service, $data);

        if (! empty($data['website'])) {
            throw ValidationException::withMessages([
                'website' => 'Permintaan tidak dapat diproses.',
            ]);
        }

        $idempotencyKey = $this->normaliseIdempotencyKey($data['idempotency_key'] ?? null);

        if ($idempotencyKey !== null) {
            $existing = Inquiry::query()
                ->where('workspace_id', $workspace->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                $issued = $this->tokens->issue($workspace, $existing);

                return [
                    'inquiry' => $existing->fresh(['customer', 'booking', 'quotations']),
                    'token' => $issued['token'],
                    'url' => $issued['url'],
                    'expires_at' => $issued['expires_at'],
                    'replayed' => true,
                ];
            }
        }

        $package = $this->resolvePackage($service, $data['package_id'] ?? null);
        $addons = $this->resolveAddons($service, $data['addon_ids'] ?? []);
        $amount = $this->calculateAmount($service, $package, $addons);
        $modelData = $this->resolveModelData($service, $data);
        $snapshot = $this->serviceSnapshot($service, $package, $addons);

        try {
            $result = DB::transaction(function () use (
                $service, $workspace, $data, $idempotencyKey,
                $amount, $modelData, $snapshot, $actor
            ) {
                $customer = $this->matchOrCreateCustomer($workspace, $data, $actor);
                $reference = $this->sequences->next('inquiry', $workspace->id, 'REQ');

                $inquiry = Inquiry::query()->create([
                    'workspace_id' => $workspace->id,
                    'workspace_customer_id' => $customer->id,
                    'service_id' => $service->id,
                    'reference' => $reference,
                    'booking_model' => $service->booking_model,
                    'status' => InquiryStatus::New,
                    'source' => 'PUBLIC',
                    'booker_name' => $data['booker_name'],
                    'booker_email' => $this->nullableLower($data['booker_email'] ?? null),
                    'booker_phone' => $this->normalisePhone($data['booker_phone'] ?? null),
                    'recipient_name' => $data['recipient_name'] ?? null,
                    'recipient_email' => $this->nullableLower($data['recipient_email'] ?? null),
                    'recipient_phone' => $this->normalisePhone($data['recipient_phone'] ?? null),
                    'service_snapshot' => $snapshot,
                    'answers' => $this->answers($service, $data),
                    'requested_date' => $modelData['requested_date'] ?? null,
                    'requested_end_date' => $modelData['requested_end_date'] ?? null,
                    'requested_start_time' => $modelData['requested_start_time'] ?? null,
                    'requested_end_time' => $modelData['requested_end_time'] ?? null,
                    'timezone' => $workspace->timezone,
                    'budget_minor' => $data['budget_minor'] ?? null,
                    'target_deadline' => $data['target_deadline'] ?? null,
                    'location' => $data['location'] ?? $service->location,
                    'idempotency_key' => $idempotencyKey,
                ]);

                $booking = null;

                if ($service->booking_model !== BookingModel::ProjectQuote) {
                    $booking = $this->createBooking(
                        $inquiry,
                        $service,
                        $snapshot,
                        $amount,
                        $modelData,
                        $actor,
                    );
                }

                $this->activity->log($workspace, 'inquiry.created', $inquiry, [
                    'reference' => $inquiry->reference,
                    'service' => $service->name,
                    'booking_model' => $service->booking_model->value,
                    'guest' => true,
                ], $actor);

                $this->outbox->queue($workspace, 'inquiry.created', $inquiry->booker_email, [
                    'inquiry_reference' => $inquiry->reference,
                    'service' => $service->name,
                    'business' => $workspace->name,
                ]);

                return [$inquiry, $booking];
            });
        } catch (QueryException $exception) {
            if ($idempotencyKey !== null && $this->isUniqueViolation($exception)) {
                $existing = Inquiry::query()
                    ->where('workspace_id', $workspace->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing !== null) {
                    $issued = $this->tokens->issue($workspace, $existing);

                    return [
                        'inquiry' => $existing,
                        'token' => $issued['token'],
                        'url' => $issued['url'],
                        'expires_at' => $issued['expires_at'],
                        'replayed' => true,
                    ];
                }
            }

            if ($this->isBookingConflict($exception)) {
                throw ValidationException::withMessages([
                    'requested_start_time' => 'Jadwal yang dipilih baru saja dipesan pelanggan lain. Silakan pilih waktu lain.',
                ]);
            }

            throw $exception;
        }

        [$inquiry] = $result;
        $issued = $this->tokens->issue($workspace, $inquiry);

        return [
            'inquiry' => $inquiry->fresh(['customer', 'booking', 'quotations']),
            'token' => $issued['token'],
            'url' => $issued['url'],
            'expires_at' => $issued['expires_at'],
            'replayed' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function validatePayload(Service $service, array $data): void
    {
        $rules = [
            'booker_name' => ['required', 'string', 'max:120'],
            'booker_email' => ['nullable', 'email', 'max:255'],
            'booker_phone' => ['nullable', 'string', 'max:30'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'package_id' => ['nullable', 'integer'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
            'answers' => ['nullable', 'array'],
            'location' => ['nullable', 'string', 'max:255'],
            'budget_minor' => ['nullable', 'integer', 'min:0'],
            'target_deadline' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ];

        if ($service->booking_model === BookingModel::Appointment) {
            $rules['requested_date'] = ['required', 'date_format:Y-m-d'];
            $rules['requested_start_time'] = ['required', 'date_format:H:i'];
        }

        if ($service->booking_model === BookingModel::EventDate) {
            $rules['requested_date'] = ['required', 'date_format:Y-m-d'];
            $rules['requested_end_date'] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:requested_date'];
            $rules['requested_start_time'] = ['nullable', 'date_format:H:i'];
            $rules['requested_end_time'] = ['nullable', 'date_format:H:i', 'required_with:requested_start_time'];
            $rules['requested_start_time'] = ['nullable', 'date_format:H:i', 'required_with:requested_end_time'];
            $rules['location'] = ['required', 'string', 'max:255'];
        }

        if ($service->booking_model === BookingModel::ProjectQuote) {
            $rules['answers.brief'] = ['required', 'string', 'min:20', 'max:5000'];
            $rules['answers.project_title'] = ['nullable', 'string', 'max:160'];
        }

        foreach ($service->formFields as $field) {
            $fieldRules = [$field->is_required ? 'required' : 'nullable'];

            $fieldRules[] = match ($field->type) {
                FormFieldType::Text => 'string',
                FormFieldType::Textarea => 'string',
                FormFieldType::Number => 'numeric',
                FormFieldType::Date => 'date',
                FormFieldType::Select => 'string',
                FormFieldType::Checkbox => 'boolean',
            };

            $rules['answers.'.$field->key] = $fieldRules;
        }

        $validator = Validator::make($data, $rules, [
            'booker_name.required' => 'Nama pemesan wajib diisi.',
            'booker_email.email' => 'Format email tidak valid.',
            'consent.accepted' => 'Persetujuan pemrosesan data diperlukan.',
            'answers.brief.required' => 'Brief proyek wajib diisi minimal 20 karakter.',
            'answers.brief.min' => 'Brief proyek minimal 20 karakter.',
            'location.required' => 'Lokasi acara wajib diisi.',
            'requested_start_time.required' => 'Waktu mulai wajib dipilih.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if (empty($data['booker_email']) && empty($data['booker_phone'])) {
            throw ValidationException::withMessages([
                'booker_email' => 'Sertakan email atau nomor telepon agar kami dapat menghubungi Anda.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function resolveModelData(Service $service, array $data): array
    {
        if ($service->booking_model === BookingModel::Appointment) {
            $slot = $this->availability->resolveAppointment(
                $service,
                $data['requested_date'],
                $data['requested_start_time'],
            );

            return [
                'requested_date' => $slot['local_date'],
                'requested_start_time' => $slot['local_start_time'],
                'requested_end_time' => $slot['local_end_time'],
                'start_at' => $slot['start_at'],
                'end_at' => $slot['end_at'],
                'local_date' => $slot['local_date'],
                'local_start_time' => $slot['local_start_time'],
                'local_end_time' => $slot['local_end_time'],
            ];
        }

        if ($service->booking_model === BookingModel::EventDate) {
            $this->availability->assertEventDateAvailable($service, $data['requested_date']);

            return [
                'requested_date' => $data['requested_date'],
                'requested_end_date' => $data['requested_end_date'] ?? $data['requested_date'],
                'requested_start_time' => $data['requested_start_time'] ?? null,
                'requested_end_time' => $data['requested_end_time'] ?? null,
                'local_date' => $data['requested_date'],
                'local_end_date' => $data['requested_end_date'] ?? $data['requested_date'],
                'local_start_time' => $data['requested_start_time'] ?? null,
                'local_end_time' => $data['requested_end_time'] ?? null,
                'start_at' => null,
                'end_at' => null,
            ];
        }

        return [
            'requested_date' => null,
            'requested_end_date' => null,
            'requested_start_time' => null,
            'requested_end_time' => null,
            'local_date' => null,
            'local_end_date' => null,
            'local_start_time' => null,
            'local_end_time' => null,
            'start_at' => null,
            'end_at' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $modelData
     */
    protected function createBooking(
        Inquiry $inquiry,
        Service $service,
        array $snapshot,
        int $amount,
        array $modelData,
        ?User $actor,
    ): Booking {
        $instant = $service->booking_model === BookingModel::Appointment
            && $service->instant_confirmation;

        $startAt = $modelData['start_at'] ?? null;
        $endAt = $modelData['end_at'] ?? null;

        if ($instant && $startAt !== null && $endAt !== null) {
            if ($this->availability->hasConflict($service->workspace, $startAt, $endAt)) {
                throw ValidationException::withMessages([
                    'requested_start_time' => 'Jadwal tersebut baru saja dipesan pelanggan lain.',
                ]);
            }
        }

        $reference = $this->sequences->next('booking', $service->workspace_id, 'BKG');

        $booking = Booking::query()->create([
            'workspace_id' => $service->workspace_id,
            'inquiry_id' => $inquiry->id,
            'workspace_customer_id' => $inquiry->workspace_customer_id,
            'service_id' => $service->id,
            'reference' => $reference,
            'booking_model' => $service->booking_model,
            'status' => $instant ? BookingStatus::Confirmed : BookingStatus::PendingReview,
            'timezone' => $service->workspace->timezone,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'local_date' => $modelData['local_date'] ?? null,
            'local_end_date' => $modelData['local_end_date'] ?? null,
            'local_start_time' => $modelData['local_start_time'] ?? null,
            'local_end_time' => $modelData['local_end_time'] ?? null,
            'service_snapshot' => $snapshot,
            'agreed_total_minor' => $amount,
            'currency' => $service->currency,
            'location' => $inquiry->location,
            'confirmed_at' => $instant ? now() : null,
            'created_by' => $actor?->id,
        ]);

        if ($instant) {
            $inquiry->update(['status' => InquiryStatus::Converted]);
        }

        return $booking;
    }

    /**
     * Conservative matching: only reuse a workspace profile when both the
     * normalised email and phone are present and match the same profile.
     * Unverified single-field equality creates a new profile instead of merging.
     *
     * @param  array<string, mixed>  $data
     */
    protected function matchOrCreateCustomer(Workspace $workspace, array $data, ?User $actor): WorkspaceCustomer
    {
        $email = $this->nullableLower($data['booker_email'] ?? null);
        $phone = $this->normalisePhone($data['booker_phone'] ?? null);

        if ($email !== null && $phone !== null) {
            $matches = WorkspaceCustomer::query()
                ->where('workspace_id', $workspace->id)
                ->where('email', $email)
                ->where('phone', $phone)
                ->limit(2)
                ->get();

            if ($matches->count() === 1) {
                return $matches->first();
            }
        }

        return WorkspaceCustomer::query()->create([
            'workspace_id' => $workspace->id,
            'name' => $data['booker_name'],
            'email' => $email,
            'phone' => $phone,
            'created_by' => $actor?->id,
        ]);
    }

    /**
     * @param  array<int, int>  $addonIds
     * @return array<int, ServiceAddon>
     */
    protected function resolveAddons(Service $service, array $addonIds): array
    {
        if ($addonIds === []) {
            return [];
        }

        $addons = $service->addons->whereIn('id', $addonIds)->where('is_active', true);

        if ($addons->count() !== count(array_unique($addonIds))) {
            throw ValidationException::withMessages([
                'addon_ids' => 'Add-on yang dipilih tidak tersedia.',
            ]);
        }

        return $addons->all();
    }

    protected function resolvePackage(Service $service, ?int $packageId): ?ServicePackage
    {
        if ($packageId === null) {
            return null;
        }

        $package = $service->packages->firstWhere('id', $packageId);

        if ($package === null || ! $package->is_active) {
            throw ValidationException::withMessages([
                'package_id' => 'Paket yang dipilih tidak tersedia.',
            ]);
        }

        return $package;
    }

    /**
     * @param  array<int, ServiceAddon>  $addons
     */
    protected function calculateAmount(Service $service, ?ServicePackage $package, array $addons): int
    {
        if ($service->booking_model === BookingModel::ProjectQuote) {
            return 0;
        }

        $base = $package !== null ? $package->price_minor : $service->base_price_minor;

        foreach ($addons as $addon) {
            $base += $addon->price_minor;
        }

        return (int) $base;
    }

    /**
     * @param  array<int, ServiceAddon>  $addons
     * @return array<string, mixed>
     */
    protected function serviceSnapshot(Service $service, ?ServicePackage $package, array $addons): array
    {
        return [
            'service_id' => $service->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'booking_model' => $service->booking_model->value,
            'duration_minutes' => $service->duration_minutes,
            'price_display_mode' => $service->price_display_mode->value,
            'base_price_minor' => $service->base_price_minor,
            'currency' => $service->currency,
            'deposit_percent' => $service->deposit_percent,
            'cancellation_policy' => $service->cancellation_policy,
            'booking_terms' => $service->booking_terms,
            'package' => $package ? [
                'id' => $package->id,
                'name' => $package->name,
                'price_minor' => $package->price_minor,
            ] : null,
            'addons' => array_map(fn (ServiceAddon $addon) => [
                'id' => $addon->id,
                'name' => $addon->name,
                'price_minor' => $addon->price_minor,
            ], $addons),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function answers(Service $service, array $data): array
    {
        $raw = $data['answers'] ?? [];

        if (! is_array($raw)) {
            $raw = [];
        }

        /** @var array<string, mixed> $answers */
        $answers = array_filter(
            $raw,
            fn (mixed $value): bool => $value !== null
                && ! (is_string($value) && trim($value) === ''),
        );

        if ($service->booking_model === BookingModel::ProjectQuote) {
            $answers['project_title'] = $answers['project_title']
                ?? ('Proyek '.$service->name);
        }

        return $answers;
    }

    protected function normaliseIdempotencyKey(?string $key): ?string
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        return Str::limit(trim($key), 100, '');
    }

    protected function nullableLower(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Str::lower(trim($value));
    }

    protected function normalisePhone(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9+]/', '', $value);

        return $digits === '' ? null : $digits;
    }

    protected function isUniqueViolation(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23505', '23000'], true);
    }

    protected function isBookingConflict(QueryException $exception): bool
    {
        return $exception->getCode() === '23P01'
            || str_contains($exception->getMessage(), 'bookings_no_overlap');
    }
}
