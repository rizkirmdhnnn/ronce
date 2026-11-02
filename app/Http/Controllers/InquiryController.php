<?php

namespace App\Http\Controllers;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Services\ActivityLogger;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    public function index(Request $request, WorkspaceContext $context): Response
    {
        $this->authorize('viewAny', Inquiry::class);

        $workspace = $context->workspace();

        $query = $workspace->inquiries()
            ->with(['customer:id,name,email,phone', 'service'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', $search)
                    ->orWhere('booker_name', 'like', $search)
                    ->orWhere('booker_email', 'like', $search)
                    ->orWhere('booker_phone', 'like', $search);
            });
        }

        $inquiries = $query->paginate(20)->withQueryString()->through(fn (Inquiry $inquiry) => [
            'id' => $inquiry->id,
            'reference' => $inquiry->reference,
            'status' => $inquiry->status->value,
            'booking_model' => $inquiry->booking_model->value,
            'booker_name' => $inquiry->booker_name,
            'requested_date' => $inquiry->requested_date?->toDateString(),
            'target_deadline' => $inquiry->target_deadline?->toDateString(),
            'created_at' => $inquiry->created_at?->toIso8601String(),
            'customer' => $inquiry->customer ? [
                'name' => $inquiry->customer->name,
            ] : null,
            'service_snapshot' => $inquiry->service_snapshot,
        ]);

        return Inertia::render('workspace/inquiries/index', [
            'inquiries' => $inquiries,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'statuses' => collect(InquiryStatus::cases())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ]);
    }

    public function show(Request $request, WorkspaceContext $context, string $inquiry): Response
    {
        $workspace = $context->workspace();
        $record = $workspace->inquiries()
            ->with([
                'customer:id,name,email,phone',
                'service',
                'quotations.items',
                'booking',
                'activityLogs',
            ])
            ->findOrFail($inquiry);

        $this->authorize('view', $record);

        if (! app(WorkspacePermission::class)->can(request()->user('web'), 'inquiry.update')) {
            $record->setAttribute('internal_notes', null);
        }

        $bookings = $workspace->bookings()->where('workspace_customer_id', $record->workspace_customer_id)->count();
        $invoices = $workspace->invoices()
            ->where('workspace_customer_id', $record->workspace_customer_id)
            ->where('document_status', '!=', 'DRAFT')
            ->get()
            ->map(fn ($invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'total_minor' => $invoice->total_minor,
                'outstanding_minor' => $invoice->outstandingTotalMinor(),
                'state' => $invoice->derivedPaymentState()->value,
            ]);

        return Inertia::render('workspace/inquiries/show', [
            'inquiry' => $record,
            'customerBookings' => $bookings,
            'customerInvoices' => $invoices,
            'allowedTransitions' => collect($record->status->allowedTransitions())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ]);
    }

    public function update(
        Request $request,
        WorkspaceContext $context,
        ActivityLogger $activity,
        string $inquiry,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->inquiries()->findOrFail($inquiry);

        $this->authorize('update', $record);

        $data = $request->validate([
            'status' => ['nullable', 'in:NEW,UNDER_REVIEW,NEEDS_INFORMATION,QUOTED,ACCEPTED,REJECTED,EXPIRED,CONVERTED,CANCELLED'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (isset($data['status'])) {
            $next = InquiryStatus::from($data['status']);

            if (! $record->status->canTransitionTo($next)) {
                return back()->withErrors([
                    'status' => 'Perubahan status dari '.$record->status->label().' ke '.$next->label().' tidak diizinkan.',
                ]);
            }

            $record->update(['status' => $next]);

            $activity->log($workspace, 'inquiry.status_changed', $record, [
                'from' => $record->getOriginal('status'),
                'to' => $next->value,
            ]);
        }

        if (array_key_exists('internal_notes', $data)) {
            $record->update(['internal_notes' => $data['internal_notes']]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permintaan diperbarui.']);

        return back();
    }
}
