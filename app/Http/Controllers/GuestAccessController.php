<?php

namespace App\Http\Controllers;

use App\Models\CustomerAccount;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Services\CustomerViewService;
use App\Services\QuotationService;
use App\Services\SecureAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class GuestAccessController extends Controller
{
    public function show(
        string $token,
        SecureAccessService $tokens,
        CustomerViewService $views,
        QuotationService $quotations,
    ): Response {
        $access = $tokens->resolve($token);

        if ($access === null || ! $access->subject instanceof Inquiry) {
            abort(410, 'Tautan akses tidak valid atau sudah kedaluwarsa.');
        }

        $inquiry = $access->subject;

        $actionable = $inquiry->quotations()
            ->whereIn('status', ['SENT', 'VIEWED'])
            ->first();

        if ($actionable !== null) {
            $quotations->markViewed($actionable);
        }

        $customer = Auth::guard('customer')->user();

        return Inertia::render('access/show', [
            'payload' => $views->inquiryView($inquiry->fresh(), $customer instanceof CustomerAccount ? $customer : null),
            'token' => $token,
            'requestCreated' => (bool) session('request_created'),
        ]);
    }

    public function acceptQuotation(
        string $token,
        string $quotation,
        Request $request,
        SecureAccessService $tokens,
        QuotationService $quotations,
    ): RedirectResponse {
        [$inquiry, $record] = $this->resolveQuotation($token, $quotation, $tokens);

        $quotations->accept($record, $inquiry->booker_name, $request->input('note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penawaran diterima. Terima kasih.']);

        return to_route('access.show', ['token' => $token]);
    }

    public function declineQuotation(
        string $token,
        string $quotation,
        Request $request,
        SecureAccessService $tokens,
        QuotationService $quotations,
    ): RedirectResponse {
        [$inquiry, $record] = $this->resolveQuotation($token, $quotation, $tokens);

        $quotations->decline($record, $inquiry->booker_name, $request->input('note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penawaran ditolak.']);

        return to_route('access.show', ['token' => $token]);
    }

    /**
     * @return array{0: Inquiry, 1: Quotation}
     */
    protected function resolveQuotation(string $token, string $quotationId, SecureAccessService $tokens): array
    {
        $access = $tokens->resolve($token);

        if ($access === null || ! $access->subject instanceof Inquiry) {
            abort(410, 'Tautan akses tidak valid atau sudah kedaluwarsa.');
        }

        $inquiry = $access->subject;

        $record = $inquiry->quotations()->where('id', $quotationId)->firstOrFail();

        abort_unless($record->workspace_id === $inquiry->workspace_id, 404);

        return [$inquiry, $record];
    }
}
