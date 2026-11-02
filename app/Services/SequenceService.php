<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    public function next(string $type, int $workspaceId, string $prefix): string
    {
        $year = now()->year;
        $key = "{$type}:{$year}";

        return DB::transaction(function () use ($key, $workspaceId, $prefix, $year) {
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

            $sequence->increment('last_number');
            $number = $sequence->fresh()->last_number;

            return sprintf('%s-%d-%06d', $prefix, $year, $number);
        });
    }
}
