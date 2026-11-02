<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request, WorkspaceContext $context, WorkspacePermission $permissions): Response
    {
        $this->authorize('viewAny', Payment::class);

        $workspace = $context->workspace();

        $pending = $workspace->payments()
            ->with(['invoice.customer:id,name', 'recorder'])
            ->where('status', PaymentStatus::PendingVerification->value)
            ->latest('received_at')
            ->get();

        $recent = $workspace->payments()
            ->with(['invoice.customer:id,name', 'verifier'])
            ->latest('received_at')
            ->limit(50)
            ->get();

        return Inertia::render('workspace/payments/index', [
            'pending' => $pending,
            'recent' => $recent,
            'can' => [
                'verify' => $permissions->can($request->user('web'), 'payment.verify'),
                'record' => $permissions->can($request->user('web'), 'payment.record'),
            ],
        ]);
    }

    public function store(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        PaymentService $payments,
        string $invoice,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'payment.record'), 403);

        $record = $context->workspace()->invoices()->findOrFail($invoice);

        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'in:BANK_TRANSFER,CASH,QRIS,EWALLET,OTHER'],
            'received_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'provider_reference' => ['nullable', 'string', 'max:255'],
            'proof_url' => ['nullable', 'url', 'max:1000'],
            'payment_schedule_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $payments->record($record, $data, $request->user('web'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pembayaran dicatat dan menunggu verifikasi.',
        ]);

        return back();
    }

    public function verify(
        Request $request,
        WorkspaceContext $context,
        PaymentService $payments,
        string $payment,
    ): RedirectResponse {
        $record = $context->workspace()->payments()->findOrFail($payment);
        $this->authorize('verify', $record);

        $payments->verify($record, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pembayaran diverifikasi.']);

        return back();
    }

    public function reject(
        Request $request,
        WorkspaceContext $context,
        PaymentService $payments,
        string $payment,
    ): RedirectResponse {
        $record = $context->workspace()->payments()->findOrFail($payment);
        $this->authorize('verify', $record);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $payments->reject($record, $data['reason'], $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pembayaran ditolak.']);

        return back();
    }

    public function refund(
        Request $request,
        WorkspaceContext $context,
        PaymentService $payments,
        string $payment,
    ): RedirectResponse {
        $record = $context->workspace()->payments()->findOrFail($payment);
        $this->authorize('refund', $record);

        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $payments->refund($record, (int) $data['amount_minor'], $data['reason'], $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Refund dicatat.']);

        return back();
    }
}
