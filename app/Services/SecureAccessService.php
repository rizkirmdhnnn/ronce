<?php

namespace App\Services;

use App\Models\SecureAccessToken;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SecureAccessService
{
    /**
     * Issue a high-entropy guest access token. Only the SHA-256 hash is stored.
     *
     * @return array{token: string, url: string, expires_at: CarbonImmutable}
     */
    public function issue(Workspace $workspace, Model $subject, ?int $ttlDays = null): array
    {
        $plain = Str::random(64);
        $ttlDays ??= (int) config('workspace.guest_token_ttl_days', 14);
        $expiresAt = now()->addDays($ttlDays);

        SecureAccessToken::query()->create([
            'workspace_id' => $workspace->id,
            'token_hash' => hash('sha256', $plain),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'purpose' => 'guest_access',
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $plain,
            'url' => route('access.show', ['token' => $plain]),
            'expires_at' => CarbonImmutable::instance($expiresAt),
        ];
    }

    public function resolve(string $plainToken): ?SecureAccessToken
    {
        if (strlen($plainToken) < 32) {
            return null;
        }

        $token = SecureAccessToken::query()
            ->with('subject')
            ->where('token_hash', hash('sha256', $plainToken))
            ->where('purpose', 'guest_access')
            ->first();

        if ($token === null || ! $token->isValid()) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();

        return $token;
    }

    public function revokeFor(Model $subject): void
    {
        SecureAccessToken::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }
}
