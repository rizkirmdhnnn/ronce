<?php

namespace App\Http\Controllers;

use App\Services\QuotationService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function store(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        QuotationService $quotations,
        string $inquiry,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->inquiries()->findOrFail($inquiry);

        $this->authorize('update', $record);

        abort_unless($permissions->can($request->user('web'), 'quotation.manage'), 403);

        $data = $this->validated($request);

        $quotation = $quotations->createVersion($record, $data['items'], $data, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penawaran '.$quotation->reference.' dibuat.']);

        return to_route('workspace.quotations.show', [
            'workspace' => $workspace->slug,
            'quotation' => $quotation->id,
        ]);
    }

    public function show(Request $request, WorkspaceContext $context, string $quotation): Response
    {
        $workspace = $context->workspace();
        $record = $workspace->quotations()
            ->with(['items', 'inquiry.customer', 'inquiry.service', 'booking'])
            ->findOrFail($quotation);

        $this->authorize('view', $record);

        return Inertia::render('workspace/quotations/show', [
            'quotation' => $record,
            'canManage' => $request->user('web')->can('manage', $record),
        ]);
    }

    public function update(
        Request $request,
        WorkspaceContext $context,
        QuotationService $quotations,
        string $quotation,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->quotations()->findOrFail($quotation);

        $this->authorize('manage', $record);

        $data = $this->validated($request);

        $quotations->updateDraft($record, $data['items'], $data, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draf penawaran diperbarui.']);

        return back();
    }

    public function send(
        Request $request,
        WorkspaceContext $context,
        QuotationService $quotations,
        string $quotation,
    ): RedirectResponse {
        $workspace = $context->workspace();
        $record = $workspace->quotations()->findOrFail($quotation);

        $this->authorize('send', $record);

        $quotations->send($record, $request->user('web'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Penawaran dikirim. Pelanggan dapat merespons melalui tautan akses aman.',
        ]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'items.*.unit_price_minor' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'discount_minor' => ['nullable', 'integer', 'min:0'],
            'deposit_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }
}
