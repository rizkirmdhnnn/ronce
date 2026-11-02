<?php

namespace App\Services;

use App\Models\CustomerAccount;
use Illuminate\Support\Facades\URL;

class CustomerVerificationService
{
    public function __construct(protected OutboxService $outbox) {}

    public function send(CustomerAccount $account): string
    {
        $url = URL::temporarySignedRoute(
            'customer.verification.verify',
            now()->addHours(24),
            [
                'id' => $account->id,
                'hash' => sha1(strtolower($account->email)),
            ],
        );

        $this->outbox->queue(null, 'customer.verification', $account->email, [
            'customer_name' => $account->name,
            'url' => $url,
        ]);

        return $url;
    }
}
