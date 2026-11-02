<?php

namespace App\Http\Controllers;

use App\Enums\BookingModel;
use App\Enums\FormFieldType;
use App\Enums\PriceDisplayMode;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Services\ActivityLogger;
use App\Services\SubscriptionService;
use App\Services\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(Request $request, WorkspaceContext $context, SubscriptionService $subscriptions): Response
    {
        $this->authorize('viewAny', Service::class);

        $workspace = $context->workspace();

        $services = $workspace->services()
            ->withCount(['inquiries', 'bookings'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('workspace/services/index', [
            'services' => $services,
            'usage' => $subscriptions->usage($workspace),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Service::class);

        return Inertia::render('workspace/services/edit', [
            'service' => null,
            'bookingModels' => collect(BookingModel::cases())->map(fn ($model) => [
                'value' => $model->value,
                'label' => $model->label(),
            ]),
            'priceModes' => collect(PriceDisplayMode::cases())->map(fn ($mode) => [
                'value' => $mode->value,
                'label' => $mode->label(),
            ]),
            'fieldTypes' => collect(FormFieldType::cases())->map(fn ($type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ]),
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function store(
        Request $request,
        WorkspaceContext $context,
        SubscriptionService $subscriptions,
        ActivityLogger $activity,
    ): RedirectResponse {
        $this->authorize('create', Service::class);

        $workspace = $context->workspace();
        $subscriptions->assertCanCreateService($workspace);

        $data = $this->validated($request);

        $service = DB::transaction(function () use ($workspace, $data, $activity) {
            $service = $workspace->services()->create([
                ...$this->serviceAttributes($data),
                'slug' => $this->uniqueSlug($workspace->id, $data['name']),
                'status' => ServiceStatus::Draft,
            ]);

            $this->syncPackages($service, $data['packages'] ?? []);
            $this->syncAddons($service, $data['addons'] ?? []);
            $this->syncFormFields($service, $data['form_fields'] ?? []);
            $this->syncAvailability($service, $data['availability'] ?? []);

            $activity->log($workspace, 'service.created', $service, [
                'name' => $service->name,
                'booking_model' => $service->booking_model->value,
            ]);

            return $service;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Layanan dibuat sebagai draf.']);

        return to_route('workspace.services.edit', [
            'workspace' => $workspace->slug,
            'service' => $service->id,
        ]);
    }

    public function edit(Request $request, WorkspaceContext $context, string $service): Response
    {
        $workspace = $context->workspace();
        $record = $workspace->services()->with(['packages', 'addons', 'formFields', 'availabilityRules'])->findOrFail($service);

        $this->authorize('view', $record);

        return Inertia::render('workspace/services/edit', [
            'service' => $record,
            'bookingModels' => collect(BookingModel::cases())->map(fn ($model) => [
                'value' => $model->value,
                'label' => $model->label(),
            ]),
            'priceModes' => collect(PriceDisplayMode::cases())->map(fn ($mode) => [
                'value' => $mode->value,
                'label' => $mode->label(),
            ]),
            'fieldTypes' => collect(FormFieldType::cases())->map(fn ($type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ]),
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function update(
        Request $request,
        WorkspaceContext $context,
        ActivityLogger $activity,
        string $service,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->services()->findOrFail($service);

        $this->authorize('update', $record);

        $data = $this->validated($request);

        DB::transaction(function () use ($record, $data, $activity) {
            $record->update($this->serviceAttributes($data));

            $this->syncPackages($record, $data['packages'] ?? []);
            $this->syncAddons($record, $data['addons'] ?? []);
            $this->syncFormFields($record, $data['form_fields'] ?? []);
            $this->syncAvailability($record, $data['availability'] ?? []);

            $activity->log($record->workspace, 'service.updated', $record, [
                'name' => $record->name,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Layanan diperbarui.']);

        return back();
    }

    public function publish(
        Request $request,
        WorkspaceContext $context,
        ActivityLogger $activity,
        string $service,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->services()->findOrFail($service);

        $this->authorize('publish', $record);

        if ($record->booking_model === BookingModel::Appointment && $record->availabilityRules()->count() === 0) {
            $this->syncAvailability($record, $this->defaultAvailability());
        }

        $record->update(['status' => ServiceStatus::Published]);

        $activity->log($workspace, 'service.published', $record, ['name' => $record->name]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Layanan diterbitkan dan dapat diakses melalui halaman publik.',
        ]);

        return back();
    }

    public function unpublish(
        Request $request,
        WorkspaceContext $context,
        ActivityLogger $activity,
        string $service,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->services()->findOrFail($service);

        $this->authorize('publish', $record);

        $record->update(['status' => ServiceStatus::Draft]);
        $activity->log($workspace, 'service.unpublished', $record, ['name' => $record->name]);

        return back();
    }

    public function archive(
        Request $request,
        WorkspaceContext $context,
        ActivityLogger $activity,
        string $service,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->services()->findOrFail($service);

        $this->authorize('delete', $record);

        $record->update(['status' => ServiceStatus::Archived, 'is_public' => false]);
        $activity->log($workspace, 'service.archived', $record, ['name' => $record->name]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Layanan diarsipkan.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:3000'],
            'category' => ['nullable', 'string', 'max:80'],
            'booking_model' => ['required', 'in:APPOINTMENT,EVENT_DATE,PROJECT_QUOTE'],
            'price_display_mode' => ['required', 'in:FIXED,STARTING_FROM,QUOTE_REQUIRED,NO_PUBLIC_PRICE'],
            'base_price_minor' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
            'slot_interval_minutes' => ['nullable', 'integer', 'min:15', 'max:1440'],
            'buffer_before_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'buffer_after_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'min_lead_time_hours' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'max_booking_days_ahead' => ['nullable', 'integer', 'min:1', 'max:730'],
            'instant_confirmation' => ['boolean'],
            'deposit_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'cancellation_policy' => ['nullable', 'string', 'max:3000'],
            'booking_terms' => ['nullable', 'string', 'max:5000'],
            'packages' => ['nullable', 'array', 'max:20'],
            'packages.*.name' => ['required', 'string', 'max:120'],
            'packages.*.description' => ['nullable', 'string', 'max:1000'],
            'packages.*.price_minor' => ['required', 'integer', 'min:0'],
            'packages.*.duration_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
            'packages.*.is_default' => ['boolean'],
            'addons' => ['nullable', 'array', 'max:30'],
            'addons.*.name' => ['required', 'string', 'max:120'],
            'addons.*.description' => ['nullable', 'string', 'max:1000'],
            'addons.*.price_minor' => ['required', 'integer', 'min:0'],
            'form_fields' => ['nullable', 'array', 'max:30'],
            'form_fields.*.key' => ['required', 'alpha_dash', 'max:60'],
            'form_fields.*.label' => ['required', 'string', 'max:160'],
            'form_fields.*.type' => ['required', 'in:TEXT,TEXTAREA,NUMBER,DATE,SELECT,CHECKBOX'],
            'form_fields.*.is_required' => ['boolean'],
            'form_fields.*.options_text' => ['nullable', 'string', 'max:1000'],
            'availability' => ['nullable', 'array', 'max:21'],
            'availability.*.day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'availability.*.start_time' => ['required', 'date_format:H:i'],
            'availability.*.end_time' => ['required', 'date_format:H:i', 'after:availability.*.start_time'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function serviceAttributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'category' => $data['category'] ?? null,
            'booking_model' => BookingModel::from($data['booking_model']),
            'price_display_mode' => PriceDisplayMode::from($data['price_display_mode']),
            'base_price_minor' => (int) ($data['base_price_minor'] ?? 0),
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 60),
            'slot_interval_minutes' => (int) ($data['slot_interval_minutes'] ?? 60),
            'buffer_before_minutes' => (int) ($data['buffer_before_minutes'] ?? 0),
            'buffer_after_minutes' => (int) ($data['buffer_after_minutes'] ?? 0),
            'min_lead_time_hours' => (int) ($data['min_lead_time_hours'] ?? 2),
            'max_booking_days_ahead' => (int) ($data['max_booking_days_ahead'] ?? 90),
            'instant_confirmation' => (bool) ($data['instant_confirmation'] ?? false),
            'deposit_percent' => (int) ($data['deposit_percent'] ?? 0),
            'location' => $data['location'] ?? null,
            'cancellation_policy' => $data['cancellation_policy'] ?? null,
            'booking_terms' => $data['booking_terms'] ?? null,
            'is_public' => true,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     */
    protected function syncPackages(Service $service, array $packages): void
    {
        $service->packages()->delete();

        foreach (array_values($packages) as $index => $package) {
            $service->packages()->create([
                'name' => $package['name'],
                'description' => $package['description'] ?? null,
                'price_minor' => (int) $package['price_minor'],
                'duration_minutes' => $package['duration_minutes'] ?? null,
                'is_default' => (bool) ($package['is_default'] ?? false),
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $addons
     */
    protected function syncAddons(Service $service, array $addons): void
    {
        $service->addons()->delete();

        foreach (array_values($addons) as $index => $addon) {
            $service->addons()->create([
                'name' => $addon['name'],
                'description' => $addon['description'] ?? null,
                'price_minor' => (int) $addon['price_minor'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    protected function syncFormFields(Service $service, array $fields): void
    {
        $service->formFields()->delete();

        foreach (array_values($fields) as $index => $field) {
            $options = $this->parseOptions($field['options_text'] ?? null);

            $service->formFields()->create([
                'key' => $field['key'],
                'label' => $field['label'],
                'type' => FormFieldType::from($field['type']),
                'options' => $options,
                'is_required' => (bool) ($field['is_required'] ?? false),
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     */
    protected function syncAvailability(Service $service, array $rules): void
    {
        $service->availabilityRules()->delete();

        if ($rules === []) {
            $rules = $this->defaultAvailability();
        }

        foreach ($rules as $rule) {
            $service->availabilityRules()->create([
                'day_of_week' => (int) $rule['day_of_week'],
                'start_time' => $rule['start_time'],
                'end_time' => $rule['end_time'],
                'is_active' => true,
            ]);
        }
    }

    /**
     * @return array<int, array{day_of_week: int, start_time: string, end_time: string}>
     */
    protected function defaultAvailability(): array
    {
        $rules = [];

        foreach ([1, 2, 3, 4, 5, 6] as $day) {
            $rules[] = [
                'day_of_week' => $day,
                'start_time' => '09:00',
                'end_time' => '17:00',
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, string>|null
     */
    protected function parseOptions(?string $text): ?array
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $parts = preg_split('/[\n,]+/', $text);

        if ($parts === false) {
            return null;
        }

        return collect($parts)
            ->map(fn (string $option) => trim($option))
            ->filter()
            ->values()
            ->all();
    }

    protected function uniqueSlug(int $workspaceId, string $name): string
    {
        $base = Str::slug($name) ?: 'layanan';
        $slug = $base;
        $counter = 1;

        while (Service::withTrashed()->where('workspace_id', $workspaceId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$counter);
        }

        return $slug;
    }
}
