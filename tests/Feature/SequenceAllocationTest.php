<?php

use App\Models\DocumentSequence;
use App\Models\Inquiry;
use App\Models\Workspace;
use App\Services\SequenceService;

test('the sequence skips references that already exist in the workspace', function () {
    $workspace = Workspace::factory()->create();
    $year = now()->year;

    // Simulate records created outside the service (seeder, import, fixtures):
    // the counter is stale at 0 while 000001 and 000002 are already taken.
    Inquiry::factory()->create([
        'workspace_id' => $workspace->id,
        'reference' => "REQ-{$year}-000001",
    ]);
    Inquiry::factory()->create([
        'workspace_id' => $workspace->id,
        'reference' => "REQ-{$year}-000002",
    ]);

    $reference = app(SequenceService::class)->next('inquiry', $workspace->id, 'REQ');

    expect($reference)->toBe(sprintf('REQ-%d-%06d', $year, 3));
});

test('the sequence keeps incrementing after it catches up with existing references', function () {
    $workspace = Workspace::factory()->create();
    $year = now()->year;

    Inquiry::factory()->create([
        'workspace_id' => $workspace->id,
        'reference' => "REQ-{$year}-000001",
    ]);

    $service = app(SequenceService::class);

    expect($service->next('inquiry', $workspace->id, 'REQ'))->toBe(sprintf('REQ-%d-%06d', $year, 2))
        ->and($service->next('inquiry', $workspace->id, 'REQ'))->toBe(sprintf('REQ-%d-%06d', $year, 3));

    expect(DocumentSequence::query()
        ->where('workspace_id', $workspace->id)
        ->where('key', "inquiry:{$year}")
        ->value('last_number'))->toBe(3);
});

test('sequences are scoped per workspace', function () {
    $workspaceA = Workspace::factory()->create();
    $workspaceB = Workspace::factory()->create();
    $year = now()->year;

    Inquiry::factory()->create([
        'workspace_id' => $workspaceA->id,
        'reference' => "REQ-{$year}-000001",
    ]);

    $service = app(SequenceService::class);

    // Workspace B has no records, so it must start from 1 even though
    // workspace A already used 000001.
    expect($service->next('inquiry', $workspaceB->id, 'REQ'))->toBe(sprintf('REQ-%d-%06d', $year, 1))
        ->and($service->next('inquiry', $workspaceA->id, 'REQ'))->toBe(sprintf('REQ-%d-%06d', $year, 2));
});

test('the demo seeder leaves sequences that do not collide with seeded references', function () {
    $this->seed();

    $workspace = Workspace::where('slug', 'ronce-studio')->firstOrFail();
    $year = now()->year;

    $sequence = DocumentSequence::query()
        ->where('workspace_id', $workspace->id)
        ->where('key', "inquiry:{$year}")
        ->first();

    expect($sequence)->not->toBeNull()
        ->and($sequence->last_number)->toBeGreaterThanOrEqual(
            $workspace->inquiries()->count()
        );

    // A brand new public reference must not collide with the seeded ones.
    $reference = app(SequenceService::class)->next('inquiry', $workspace->id, 'REQ');

    expect(Inquiry::query()
        ->where('workspace_id', $workspace->id)
        ->where('reference', $reference)
        ->exists())->toBeFalse();
});
