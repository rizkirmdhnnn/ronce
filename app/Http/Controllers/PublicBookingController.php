<?php

namespace App\Http\Controllers;

use App\Enums\BookingModel;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\Workspace;
use App\Services\AvailabilityService;
use App\Services\PublicRequestService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicBookingController extends Controller
{
    public function showBusiness(string $workspace): Response
    {
        $business = $this->publishedWorkspace($workspace);

        $services = $business->services()
            ->where('status', ServiceStatus::Published->value)
            ->where('is_public', true)
            ->with(['packages' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'description' => $service->description,
                'category' => $service->category,
                'booking_model' => $service->booking_model->value,
                'booking_model_label' => $service->booking_model->label(),
                'price_label' => $service->priceLabel(),
                'duration_minutes' => $service->duration_minutes,
                'packages' => $service->packages->map(fn ($package) => [
                    'name' => $package->name,
                    'price_minor' => $package->price_minor,
                ]),
            ]);

        return Inertia::render('public/business', [
            'business' => $this->businessPayload($business),
            'services' => $services,
        ]);
    }

    public function showService(
        string $workspace,
        string $service,
        AvailabilityService $availability,
    ): Response {
        $business = $this->publishedWorkspace($workspace);
        $offering = $this->publishedService($business, $service);
        $offering->load(['packages', 'addons', 'formFields', 'availabilityRules']);

        $initialDate = null;
        $initialSlots = [];

        if ($offering->booking_model === BookingModel::Appointment) {
            [$initialDate, $initialSlots] = $this->nextAvailableDate($offering, $availability);
        }

        $timezone = $business->timezone;

        return Inertia::render('public/service', [
            'business' => $this->businessPayload($business),
            'service' => [
                'id' => $offering->id,
                'name' => $offering->name,
                'slug' => $offering->slug,
                'description' => $offering->description,
                'category' => $offering->category,
                'booking_model' => $offering->booking_model->value,
                'booking_model_label' => $offering->booking_model->label(),
                'price_display_mode' => $offering->price_display_mode->value,
                'price_label' => $offering->priceLabel(),
                'base_price_minor' => $offering->base_price_minor,
                'currency' => $offering->currency,
                'duration_minutes' => $offering->duration_minutes,
                'location' => $offering->location,
                'cancellation_policy' => $offering->cancellation_policy,
                'booking_terms' => $offering->booking_terms,
                'packages' => $offering->packages->where('is_active', true)->map(fn ($package) => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'description' => $package->description,
                    'price_minor' => $package->price_minor,
                    'duration_minutes' => $package->duration_minutes,
                    'is_default' => $package->is_default,
                ])->values(),
                'addons' => $offering->addons->where('is_active', true)->map(fn ($addon) => [
                    'id' => $addon->id,
                    'name' => $addon->name,
                    'description' => $addon->description,
                    'price_minor' => $addon->price_minor,
                ])->values(),
                'form_fields' => $offering->formFields->map(fn ($field) => [
                    'key' => $field->key,
                    'label' => $field->label,
                    'type' => $field->type->value,
                    'options' => $field->options,
                    'required' => $field->is_required,
                ])->values(),
            ],
            'initialDate' => $initialDate,
            'initialSlots' => $initialSlots,
            'minDate' => now($timezone)->toDateString(),
            'maxDate' => now($timezone)->addDays($offering->max_booking_days_ahead)->toDateString(),
            'timezone' => $timezone,
        ]);
    }

    public function availability(
        string $workspace,
        string $service,
        Request $request,
        AvailabilityService $availability,
    ): JsonResponse {
        $business = $this->publishedWorkspace($workspace);
        $offering = $this->publishedService($business, $service);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'data' => [
                'date' => $data['date'],
                'timezone' => $business->timezone,
                'slots' => $availability->slotsFor($offering, $data['date']),
            ],
        ]);
    }

    public function store(
        string $workspace,
        string $service,
        Request $request,
        PublicRequestService $publicRequests,
    ): RedirectResponse {
        $business = $this->publishedWorkspace($workspace);
        $offering = $this->publishedService($business, $service);

        $result = $publicRequests->submit($offering, $request->all());

        return redirect()
            ->route('access.show', ['token' => $result['token']])
            ->with('request_created', true);
    }

    protected function publishedWorkspace(string $slug): Workspace
    {
        return Workspace::query()
            ->where('slug', $slug)
            ->where('status', 'ACTIVE')
            ->firstOrFail();
    }

    protected function publishedService(Workspace $workspace, string $slug): Service
    {
        return $workspace->services()
            ->where('slug', $slug)
            ->where('status', ServiceStatus::Published->value)
            ->where('is_public', true)
            ->firstOrFail();
    }

    /**
     * @return array{0: ?string, 1: array<int, array{time: string, label: string}>}
     */
    protected function nextAvailableDate(Service $service, AvailabilityService $availability): array
    {
        $timezone = $service->workspace->timezone;

        for ($offset = 0; $offset <= 14; $offset++) {
            $date = CarbonImmutable::now($timezone)->addDays($offset)->toDateString();
            $slots = $availability->slotsFor($service, $date);

            if ($slots !== []) {
                return [$date, $slots];
            }
        }

        return [CarbonImmutable::now($timezone)->addDay()->toDateString(), []];
    }

    /**
     * @return array<string, mixed>
     */
    protected function businessPayload(Workspace $workspace): array
    {
        return [
            'name' => $workspace->name,
            'slug' => $workspace->slug,
            'tagline' => $workspace->tagline,
            'description' => $workspace->description,
            'email' => $workspace->email,
            'phone' => $workspace->phone,
            'website' => $workspace->website,
            'address' => $workspace->address,
            'brand_color' => $workspace->brand_color,
            'timezone' => $workspace->timezone,
        ];
    }
}
