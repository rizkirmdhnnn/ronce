<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceDocumentStatus;
use App\Models\Invoice;
use App\Services\InvoiceStatusService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        InvoiceStatusService $invoiceStatus,
    ): Response {
        abort_unless($permissions->can($request->user('web'), 'report.view'), 403);

        $workspace = $context->workspace();

        $bookings = $workspace->bookings()->where('status', 'CONFIRMED');

        $invoices = $workspace->invoices()->where('document_status', InvoiceDocumentStatus::Issued)->get();

        $invoiced = (int) $invoices->sum('total_minor');
        $paid = (int) $invoices->sum(fn (Invoice $invoice) => $invoiceStatus->paidMinor($invoice));
        $outstanding = (int) $invoices->sum(fn (Invoice $invoice) => $invoice->outstandingTotalMinor());

        $jobCounts = $workspace->jobs()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('workspace/reports', [
            'summary' => [
                'confirmed_bookings' => (clone $bookings)->count(),
                'booked_value_minor' => (int) (clone $bookings)->sum('agreed_total_minor'),
                'invoiced_minor' => $invoiced,
                'paid_minor' => $paid,
                'outstanding_minor' => $outstanding,
                'invoice_count' => $invoices->count(),
                'overdue_count' => $invoices->filter(
                    fn (Invoice $invoice) => $invoiceStatus->stateFor($invoice)->value === 'OVERDUE'
                )->count(),
            ],
            'jobCounts' => $jobCounts,
            'recentInvoices' => $invoices->sortByDesc('created_at')->take(10)->values()->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'total_minor' => $invoice->total_minor,
                'paid_minor' => $invoiceStatus->paidMinor($invoice),
                'state' => $invoiceStatus->stateFor($invoice)->value,
                'due_date' => $invoice->due_date?->toDateString(),
            ]),
        ]);
    }
}
