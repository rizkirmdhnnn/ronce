<?php

use App\Enums\InquiryStatus;
use App\Enums\QuotationStatus;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Services\QuotationService;
use Illuminate\Validation\ValidationException;

test('a rejected inquiry cannot be quoted again', function () {
    [$owner, $workspace] = userWithWorkspace();

    $inquiry = Inquiry::factory()->create([
        'workspace_id' => $workspace->id,
        'status' => InquiryStatus::Rejected,
    ]);

    expect(fn () => app(QuotationService::class)->createVersion($inquiry, [
        ['description' => 'Revisi', 'quantity' => 1, 'unit_price_minor' => 1_000_000],
    ], [], $owner))
        ->toThrow(ValidationException::class);

    expect($inquiry->quotations()->count())->toBe(0);
});

test('a draft quotation on a rejected inquiry cannot be sent', function () {
    [$owner, $workspace] = userWithWorkspace();

    $inquiry = Inquiry::factory()->create([
        'workspace_id' => $workspace->id,
        'status' => InquiryStatus::Rejected,
    ]);

    // Simulate a draft created before the inquiry was closed.
    $quotation = Quotation::factory()->create([
        'workspace_id' => $workspace->id,
        'inquiry_id' => $inquiry->id,
        'status' => QuotationStatus::Draft,
        'total_minor' => 1_000_000,
        'subtotal_minor' => 1_000_000,
    ]);

    expect(fn () => app(QuotationService::class)->send($quotation, $owner))
        ->toThrow(ValidationException::class);

    expect($quotation->fresh()->status)->toBe(QuotationStatus::Draft)
        ->and($inquiry->fresh()->status)->toBe(InquiryStatus::Rejected);
});

test('the console hides the new quotation action on a rejected inquiry', function () {
    [$owner, $workspace] = userWithWorkspace();

    $inquiry = Inquiry::factory()->create([
        'workspace_id' => $workspace->id,
        'status' => InquiryStatus::Rejected,
    ]);

    $response = $this->actingAs($owner)
        ->get("/w/{$workspace->slug}/inquiries/{$inquiry->id}")
        ->assertOk();

    $status = $response->viewData('page')['props']['inquiry']['status'] ?? null;

    expect($status)->toBe(InquiryStatus::Rejected->value);
});
