<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\InvoiceStatusService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(
        Request $request,
        WorkspaceContext $context,
        InvoiceStatusService $invoiceStatus,
    ): Response {
        $this->authorize('viewAny', Invoice::class);

        $workspace = $context->workspace();

        $query = $workspace->invoices()
            ->with(['customer:id,name,email', 'booking', 'job'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('document_status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(function ($builder) use ($search) {
                $builder->where('number', 'like', $search)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $search));
            });
        }

        $invoices = $query->paginate(20)->withQueryString()->through(fn (Invoice $invoice) => [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'customer' => $invoice->customer?->name,
            'total_minor' => $invoice->total_minor,
            'paid_minor' => $invoiceStatus->paidMinor($invoice),
            'outstanding_minor' => $invoice->outstandingTotalMinor(),
            'document_status' => $invoice->document_status->value,
            'state' => $invoiceStatus->stateFor($invoice)->value,
            'state_label' => $invoiceStatus->stateFor($invoice)->label(),
            'due_date' => $invoice->due_date?->toDateString(),
            'issue_date' => $invoice->issue_date?->toDateString(),
        ]);

        return Inertia::render('workspace/invoices/index', [
            'invoices' => $invoices,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
        ]);
    }

    public function create(Request $request, WorkspaceContext $context, WorkspacePermission $permissions): Response
    {
        $this->authorize('create', Invoice::class);

        $workspace = $context->workspace();
        $customers = $workspace->customers()->orderBy('name')->get(['id', 'name', 'email']);

        $bookings = $workspace->bookings()
            ->with('customer')
            ->whereIn('status', ['CONFIRMED', 'COMPLETED'])
            ->latest()
            ->get()
            ->map(fn ($booking) => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'customer_id' => $booking->workspace_customer_id,
                'customer_name' => $booking->customer?->name,
                'service' => $booking->service_snapshot['name'] ?? null,
                'agreed_total_minor' => $booking->agreed_total_minor,
            ]);

        $jobs = $workspace->jobs()
            ->with('customer')
            ->whereNotIn('status', ['CANCELLED'])
            ->latest()
            ->get()
            ->map(fn ($job) => [
                'id' => $job->id,
                'reference' => $job->reference,
                'customer_id' => $job->workspace_customer_id,
                'customer_name' => $job->customer?->name,
                'title' => $job->title,
            ]);

        return Inertia::render('workspace/invoices/create', [
            'customers' => $customers,
            'bookings' => $bookings,
            'jobs' => $jobs,
            'selectedBooking' => $request->integer('booking') ?: null,
            'selectedJob' => $request->integer('job') ?: null,
            'currency' => $workspace->currency,
            'canViewPayments' => $permissions->can($request->user('web'), 'invoice.view'),
        ]);
    }

    public function store(
        Request $request,
        WorkspaceContext $context,
        InvoiceService $invoices,
    ): RedirectResponse {
        $this->authorize('create', Invoice::class);

        $workspace = $context->workspace();

        $data = $request->validate([
            'workspace_customer_id' => ['required', 'integer'],
            'booking_id' => ['nullable', 'integer'],
            'job_id' => ['nullable', 'integer'],
            'quotation_id' => ['nullable', 'integer'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'discount_minor' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'items.*.unit_price_minor' => ['required', 'integer', 'min:0'],
            'schedules' => ['nullable', 'array', 'max:20'],
            'schedules.*.label' => ['required', 'string', 'max:120'],
            'schedules.*.amount_minor' => ['required', 'integer', 'min:0'],
            'schedules.*.due_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $invoice = $invoices->create($workspace, $data['items'], $data, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invoice '.$invoice->number.' dibuat sebagai draf.']);

        return to_route('workspace.invoices.show', [
            'workspace' => $workspace->slug,
            'invoice' => $invoice->id,
        ]);
    }

    public function show(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        InvoiceStatusService $invoiceStatus,
        string $invoice,
    ): Response {
        $workspace = $context->workspace();
        $record = $workspace->invoices()
            ->with([
                'customer:id,name,email',
                'booking',
                'job',
                'quotation',
                'items',
                'schedules',
                'payments.allocations',
                'payments.refunds',
            ])
            ->findOrFail($invoice);

        $this->authorize('view', $record);

        $canRecordPayments = $permissions->can($request->user('web'), 'payment.record');

        return Inertia::render('workspace/invoices/show', [
            'invoice' => $record,
            'state' => [
                'value' => $invoiceStatus->stateFor($record)->value,
                'label' => $invoiceStatus->stateFor($record)->label(),
                'paid_minor' => $invoiceStatus->paidMinor($record),
                'outstanding_minor' => $record->outstandingTotalMinor(),
            ],
            'can' => [
                'issue' => $request->user('web')->can('issue', $record),
                'void' => $request->user('web')->can('void', $record),
                'record_payment' => $canRecordPayments,
                'verify_payment' => $permissions->can($request->user('web'), 'payment.verify'),
            ],
        ]);
    }

    public function issue(
        Request $request,
        WorkspaceContext $context,
        InvoiceService $invoices,
        string $invoice,
    ): RedirectResponse {
        $record = $context->workspace()->invoices()->findOrFail($invoice);
        $this->authorize('issue', $record);

        $invoices->issue($record, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invoice diterbitkan.']);

        return back();
    }

    public function void(
        Request $request,
        WorkspaceContext $context,
        InvoiceService $invoices,
        string $invoice,
    ): RedirectResponse {
        $record = $context->workspace()->invoices()->findOrFail($invoice);
        $this->authorize('void', $record);

        $invoices->void($record, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invoice dibatalkan.']);

        return back();
    }

    public function storeSchedule(
        Request $request,
        WorkspaceContext $context,
        InvoiceService $invoices,
        string $invoice,
    ): RedirectResponse {
        $record = $context->workspace()->invoices()->findOrFail($invoice);
        $this->authorize('issue', $record);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'amount_minor' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $invoices->addSchedule($record, $data, $request->user('web'));

        return back();
    }
}
