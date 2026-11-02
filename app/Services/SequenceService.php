<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    /**
     * Allocate the next reference for a document type in a workspace.
     *
     * The counter is authoritative, but it can lag behind the data when records
     * are created outside this service (seeders, imports, manual fixtures). A
     * stale counter used to produce a duplicate reference and a 500 on the next
     * public submission, so the allocation now skips numbers that are already
     * taken by an existing record.
     */
    public function next(string $type, int $workspaceId, string $prefix): string
    {
        $year = now()->year;
        $key = "{$type}:{$year}";

        return DB::transaction(function () use ($type, $key, $workspaceId, $prefix, $year) {
            DocumentSequence::query()->insertOrIgnore([
                'workspace_id' => $workspaceId,
                'key' => $key,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DocumentSequence::query()
                ->where('workspace_id', $workspaceId)
                ->where('key', $key)
                ->lockForUpdate()
                ->firstOrFail();

            $taken = $this->existingNumbers($type, $workspaceId, $prefix, $year);

            $number = (int) $sequence->last_number;

            do {
                $number++;
            } while (in_array($number, $taken, true));

            $sequence->update(['last_number' => $number]);

            return sprintf('%s-%d-%06d', $prefix, $year, $number);
        });
    }

    /**
     * Numbers already used by stored references for this document type/year.
     *
     * @return array<int, int>
     */
    protected function existingNumbers(string $type, int $workspaceId, string $prefix, int $year): array
    {
        $table = match ($type) {
            'inquiry' => 'inquiries',
            'quotation' => 'quotations',
            'booking' => 'bookings',
            'job' => 'service_jobs',
            'invoice' => 'invoices',
            'payment' => 'payments',
            default => null,
        };

        if ($table === null) {
            return [];
        }

        $column = $table === 'invoices' ? 'number' : 'reference';
        $needle = "{$prefix}-{$year}-";

        return DB::table($table)
            ->where('workspace_id', $workspaceId)
            ->where($column, 'like', $needle.'%')
            ->pluck($column)
            ->map(fn ($value) => (int) substr((string) $value, strlen($needle)))
            ->all();
    }
}
