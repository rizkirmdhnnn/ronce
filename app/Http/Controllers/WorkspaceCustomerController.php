<?php

namespace App\Http\Controllers;

use App\Models\WorkspaceCustomer;
use App\Services\ActivityLogger;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceCustomerController extends Controller
{
    public function index(Request $request, WorkspaceContext $context): Response
    {
        $this->authorize('viewAny', WorkspaceCustomer::class);

        $workspace = $context->workspace();

        $query = $workspace->customers()
            ->withCount(['inquiries', 'bookings', 'jobs'])
            ->latest();

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('phone', 'like', $search);
            });
        }

        return Inertia::render('workspace/customers/index', [
            'customers' => $query->paginate(20)->withQueryString(),
            'filters' => [
                'search' => $request->string('search')->toString(),
            ],
        ]);
    }

    public function show(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        string $customer,
    ): Response {
        $workspace = $context->workspace();
        $record = $workspace->customers()
            ->with([
                'inquiries.service',
                'bookings',
                'jobs',
                'account',
            ])
            ->findOrFail($customer);

        $this->authorize('view', $record);

        $canFinance = $permissions->can($request->user('web'), 'invoice.view');
        $canNote = $permissions->can($request->user('web'), 'customer.note');

        return Inertia::render('workspace/customers/show', [
            'customer' => [
                'id' => $record->id,
                'name' => $record->name,
                'email' => $record->email,
                'phone' => $record->phone,
                'notes' => $canNote ? $record->notes : null,
                'tags' => $record->tags ?? [],
                'linked_account' => $record->account ? [
                    'id' => $record->account->id,
                    'name' => $record->account->name,
                    'linked_at' => $record->linked_at?->toIso8601String(),
                ] : null,
                'inquiries' => $record->inquiries->map(fn ($inquiry) => [
                    'id' => $inquiry->id,
                    'reference' => $inquiry->reference,
                    'status' => $inquiry->status->value,
                    'created_at' => $inquiry->created_at?->toIso8601String(),
                    'service' => $inquiry->service ? ['name' => $inquiry->service->name] : null,
                ])->values(),
                'bookings' => $record->bookings->map(fn ($booking) => [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'status' => $booking->status->value,
                    'local_date' => $booking->local_date?->toDateString(),
                    'agreed_total_minor' => $booking->agreed_total_minor,
                ])->values(),
                'jobs' => $record->jobs->map(fn ($job) => [
                    'id' => $job->id,
                    'reference' => $job->reference,
                    'title' => $job->title,
                    'status' => $job->status->value,
                ])->values(),
                'invoices' => $canFinance ? $workspace->invoices()->where('workspace_customer_id', $record->id)->get()->map(fn ($invoice) => [
                    'id' => $invoice->id,
                    'number' => $invoice->number,
                    'total_minor' => $invoice->total_minor,
                    'outstanding_minor' => $invoice->outstandingTotalMinor(),
                    'state' => $invoice->derivedPaymentState()->value,
                ]) : [],
            ],
            'can' => [
                'note' => $canNote,
                'finance' => $canFinance,
            ],
        ]);
    }

    public function update(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        ActivityLogger $activity,
        string $customer,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->customers()->findOrFail($customer);

        $this->authorize('update', $record);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (array_key_exists('notes', $data) && ! $permissions->can($request->user('web'), 'customer.note')) {
            unset($data['notes']);
        }

        $record->update($data);

        $activity->log($workspace, 'customer.updated', $record, [
            'name' => $record->name,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pelanggan diperbarui.']);

        return back();
    }
}
