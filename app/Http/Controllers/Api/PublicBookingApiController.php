<?php

namespace App\Http\Controllers\Api;

use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\Workspace;
use App\Services\AvailabilityService;
use App\Services\CustomerViewService;
use App\Services\PublicRequestService;
use App\Services\SecureAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicBookingApiController extends Controller
{
    public function availability(
        string $workspace,
        string $service,
        Request $request,
        AvailabilityService $availability,
    ): JsonResponse {
        $business = $this->workspace($workspace);
        $offering = $this->service($business, $service);

        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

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
    ): JsonResponse {
        $business = $this->workspace($workspace);
        $offering = $this->service($business, $service);

        $payload = $request->all();

        if ($request->header('Idempotency-Key') && empty($payload['idempotency_key'])) {
            $payload['idempotency_key'] = $request->header('Idempotency-Key');
        }

        try {
            $result = $publicRequests->submit($offering, $payload);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_FAILED',
                    'message' => $exception->getMessage(),
                    'details' => $exception->errors(),
                    'request_id' => (string) str()->uuid(),
                ],
            ], 422);
        }

        return response()->json([
            'data' => [
                'reference' => $result['inquiry']->reference,
                'status' => $result['inquiry']->status->value,
                'next_step' => 'BUSINESS_REVIEW',
                'replayed' => $result['replayed'],
                'customer_access' => [
                    'url' => $result['url'],
                    'expires_at' => $result['expires_at']->toIso8601String(),
                ],
            ],
        ], $result['replayed'] ? 200 : 201);
    }

    public function access(
        string $token,
        SecureAccessService $tokens,
        CustomerViewService $views,
    ): JsonResponse {
        $access = $tokens->resolve($token);

        if ($access === null || ! $access->subject instanceof Inquiry) {
            return response()->json([
                'error' => [
                    'code' => 'ACCESS_LINK_INVALID',
                    'message' => 'Tautan akses tidak valid atau sudah kedaluwarsa.',
                ],
            ], 410);
        }

        return response()->json(['data' => $views->inquiryView($access->subject->fresh())]);
    }

    protected function workspace(string $slug): Workspace
    {
        return Workspace::query()->where('slug', $slug)->where('status', 'ACTIVE')->firstOrFail();
    }

    protected function service(Workspace $workspace, string $slug): Service
    {
        return $workspace->services()
            ->where('slug', $slug)
            ->where('status', ServiceStatus::Published->value)
            ->where('is_public', true)
            ->firstOrFail();
    }
}
