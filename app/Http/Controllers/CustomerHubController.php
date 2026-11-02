<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingClaim;
use App\Models\CustomerAccount;
use App\Models\Inquiry;
use App\Services\ActivityLogger;
use App\Services\CustomerViewService;
use App\Services\SecureAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerHubController extends Controller
{
    public function index(Request $request, CustomerViewService $views): Response
    {
        /** @var CustomerAccount $account */
        $account = $request->user('customer');

        $bookings = Booking::query()
            ->with(['workspace', 'customer', 'job.deliveryLinks', 'invoices.allocations.payment'])
            ->whereHas('customer', fn ($query) => $query->where('customer_account_id', $account->id))
            ->orderByDesc('local_date')
            ->orderByDesc('created_at')
            ->get();

        $pendingInquiries = Inquiry::query()
            ->with(['workspace', 'service', 'quotations.items'])
            ->whereHas('customer', fn ($query) => $query->where('customer_account_id', $account->id))
            ->whereDoesntHave('booking')
            ->latest()
            ->get();

        return Inertia::render('customer/hub/index', [
            'bookings' => $bookings->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'business' => $booking->workspace->name,
                'service' => $booking->service_snapshot['name'] ?? 'Layanan',
                'status' => $booking->status->value,
                'status_label' => $booking->status->label(),
                'date' => $booking->local_date?->toDateString(),
                'start_time' => $booking->local_start_time,
                'timezone' => $booking->timezone,
                'outstanding_minor' => $booking->invoices->sum(fn ($invoice) => $invoice->outstandingTotalMinor()),
                'has_shared_delivery' => $booking->job?->deliveryLinks->where('visibility', 'CUSTOMER_SHARED')->isNotEmpty() ?? false,
            ]),
            'requests' => $pendingInquiries->map(fn (Inquiry $inquiry) => [
                'reference' => $inquiry->reference,
                'business' => $inquiry->workspace->name,
                'service' => $inquiry->service_snapshot['name'] ?? 'Layanan',
                'status' => $inquiry->status->value,
                'status_label' => $inquiry->status->label(),
                'created_at' => $inquiry->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function show(
        Request $request,
        string $booking,
        CustomerViewService $views,
    ): Response {
        /** @var CustomerAccount $account */
        $account = $request->user('customer');

        $record = Booking::query()
            ->with(['workspace', 'inquiry', 'customer'])
            ->whereHas('customer', fn ($query) => $query->where('customer_account_id', $account->id))
            ->findOrFail($booking);

        $payload = $record->inquiry
            ? $views->inquiryView($record->inquiry, $account)
            : [
                'business' => [
                    'name' => $record->workspace->name,
                    'slug' => $record->workspace->slug,
                ],
                'reference' => $record->reference,
                'status' => $record->status->value,
                'status_label' => $record->status->label(),
                'booking' => $views->bookingView($record),
            ];

        return Inertia::render('customer/hub/show', [
            'payload' => $payload,
        ]);
    }

    public function claim(
        Request $request,
        SecureAccessService $tokens,
        ActivityLogger $activity,
    ): RedirectResponse {
        /** @var CustomerAccount $account */
        $account = $request->user('customer');

        $data = $request->validate([
            'access_token' => ['required', 'string'],
        ]);

        $access = $tokens->resolve($data['access_token']);

        if ($access === null || ! $access->subject instanceof Inquiry) {
            return back()->withErrors([
                'access_token' => 'Tautan akses tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        if (! $account->hasVerifiedEmail()) {
            return back()->withErrors([
                'access_token' => 'Verifikasi email akun Anda sebelum menautkan booking.',
            ]);
        }

        $inquiry = $access->subject;
        $customer = $inquiry->customer;

        if ($customer->customer_account_id !== null && $customer->customer_account_id !== $account->id) {
            abort(403, 'Booking ini sudah tertaut ke akun pelanggan lain.');
        }

        DB::transaction(function () use ($customer, $account, $inquiry, $activity) {
            if ($customer->customer_account_id === null) {
                $customer->update([
                    'customer_account_id' => $account->id,
                    'linked_at' => now(),
                ]);

                BookingClaim::query()->firstOrCreate(
                    [
                        'workspace_customer_id' => $customer->id,
                        'customer_account_id' => $account->id,
                    ],
                    [
                        'inquiry_id' => $inquiry->id,
                        'method' => 'SECURE_TOKEN',
                        'claimed_at' => now(),
                    ],
                );

                $activity->log($inquiry->workspace, 'customer.account_linked', $customer, [
                    'customer_account_id' => $account->id,
                    'method' => 'SECURE_TOKEN',
                    'inquiry_reference' => $inquiry->reference,
                ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Booking berhasil ditautkan ke akun Anda.']);

        $booking = $inquiry->booking;

        return $booking
            ? to_route('customer.hub.show', ['booking' => $booking->id])
            : to_route('customer.hub.index');
    }
}
