<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceStatusService;
use App\Services\SubscriptionService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function redirect(Request $request): Response|RedirectResponse
    {
        $first = $request->user('web')
            ->workspaceMemberships()
            ->with('workspace')
            ->where('status', 'ACTIVE')
            ->first();

        if ($first?->workspace === null) {
            return Inertia::render('workspaces/index', [
                'workspaces' => [],
            ]);
        }

        return to_route('workspace.dashboard', ['workspace' => $first->workspace->slug]);
    }

    public function index(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        SubscriptionService $subscriptions,
        InvoiceStatusService $invoiceStatus,
    ): Response {
        $workspace = $context->workspace();
        $membership = $context->membership();
        $user = $request->user('web');

        $canInquiries = $permissions->can($user, 'inquiry.view');
        $canBookings = $permissions->can($user, 'booking.view');
        $canFinance = $permissions->can($user, 'invoice.view');
        $canAllJobs = $permissions->can($user, 'job.view.all');

        $metrics = [
            'new_inquiries' => $canInquiries
                ? $workspace->inquiries()->whereIn('status', ['NEW', 'UNDER_REVIEW', 'NEEDS_INFORMATION'])->count()
                : null,
            'quotations_awaiting' => $permissions->can($user, 'quotation.view')
                ? $workspace->quotations()->whereIn('status', ['SENT', 'VIEWED'])->count()
                : null,
            'upcoming_bookings' => $canBookings
                ? $workspace->bookings()->where('status', 'CONFIRMED')->whereDate('local_date', '>=', today($workspace->timezone))->count()
                : null,
            'active_jobs' => $canAllJobs
                ? $workspace->jobs()->whereNotIn('status', ['COMPLETED', 'CANCELLED'])->count()
                : $workspace->jobs()->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                    ->whereHas('activeAssignments', fn ($query) => $query->where('workspace_membership_id', $membership->id))
                    ->count(),
            'completed_jobs' => $canAllJobs
                ? $workspace->jobs()->where('status', 'COMPLETED')->count()
                : $workspace->jobs()->where('status', 'COMPLETED')
                    ->whereHas('activeAssignments', fn ($query) => $query->where('workspace_membership_id', $membership->id))
                    ->count(),
            'outstanding_minor' => null,
            'overdue_count' => null,
        ];

        if ($canFinance) {
            $issued = $workspace->invoices()->where('document_status', 'ISSUED')->get();
            $metrics['outstanding_minor'] = $issued->sum(fn (Invoice $invoice) => $invoice->outstandingTotalMinor());
            $metrics['overdue_count'] = $issued->filter(
                fn (Invoice $invoice) => $invoiceStatus->stateFor($invoice)->value === 'OVERDUE'
            )->count();
        }

        $recentPayments = $permissions->can($user, 'invoice.view')
            ? $workspace->payments()->with('invoice')->latest('received_at')->limit(5)->get()
            : collect();

        $recentActivity = $permissions->can($user, 'report.view')
            ? $workspace->activityLogs()->latest()->limit(8)->get()
            : collect();

        return Inertia::render('workspace/overview', [
            'metrics' => $metrics,
            'usage' => $subscriptions->usage($workspace),
            'recentPayments' => $recentPayments,
            'recentActivity' => $recentActivity,
            'can' => [
                'inquiries' => $canInquiries,
                'bookings' => $canBookings,
                'finance' => $canFinance,
                'jobs' => true,
                'services' => $permissions->can($user, 'service.manage'),
            ],
        ]);
    }
}
