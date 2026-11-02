<?php

use App\Enums\MembershipRole;

return [
    'default_timezone' => 'Asia/Jakarta',
    'default_currency' => 'IDR',
    'default_locale' => 'id',

    /*
    |--------------------------------------------------------------------------
    | Role capability map
    |--------------------------------------------------------------------------
    |
    | Capabilities are checked server-side by App\Services\WorkspacePermission.
    | "OWNER" receives every capability at runtime. UI visibility is derived
    | from the same list but is never treated as authorization.
    |
    */
    'roles' => [
        MembershipRole::Owner->value => ['*'],

        MembershipRole::Admin->value => [
            'workspace.view', 'workspace.update', 'workspace.member.manage',
            'service.view', 'service.manage', 'service.publish',
            'inquiry.view', 'inquiry.update',
            'quotation.view', 'quotation.manage', 'quotation.send',
            'booking.view', 'booking.update', 'booking.confirm', 'booking.cancel',
            'job.view.all', 'job.manage', 'job.assign', 'job.update', 'job.task.update',
            'customer.view', 'customer.manage', 'customer.note',
            'invoice.view', 'invoice.manage', 'invoice.issue',
            'payment.record', 'payment.verify',
            'calendar.view', 'report.view', 'report.finance',
        ],

        MembershipRole::Manager->value => [
            'workspace.view',
            'service.view', 'service.manage', 'service.publish',
            'inquiry.view', 'inquiry.update',
            'quotation.view', 'quotation.manage', 'quotation.send',
            'booking.view', 'booking.update', 'booking.confirm', 'booking.cancel',
            'job.view.all', 'job.manage', 'job.assign', 'job.update', 'job.task.update',
            'customer.view', 'customer.manage', 'customer.note',
            'invoice.view', 'invoice.manage',
            'calendar.view', 'report.view',
        ],

        MembershipRole::Finance->value => [
            'workspace.view',
            'inquiry.view',
            'booking.view',
            'job.view.all',
            'customer.view',
            'invoice.view', 'invoice.manage', 'invoice.issue',
            'payment.record', 'payment.verify',
            'calendar.view', 'report.view', 'report.finance',
        ],

        MembershipRole::Staff->value => [
            'workspace.view',
            'job.view.assigned', 'job.update', 'job.task.update',
            'calendar.view',
        ],

        MembershipRole::Freelancer->value => [
            'workspace.view',
            'job.view.assigned', 'job.task.update',
            'calendar.view',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Plan limits
    |--------------------------------------------------------------------------
    |
    | Prices are illustrative MVP plans from the specification hypothesis and
    | are not charged by this application. Billing remains manual until a
    | provider is selected (ADR-005). -1 means unlimited.
    |
    */
    'plans' => [
        'TRIAL' => [
            'label' => 'Uji Coba',
            'price_minor' => 0,
            'trial_days' => 14,
            'limits' => ['services' => 3, 'members' => 3],
        ],
        'STARTER' => [
            'label' => 'Starter',
            'price_minor' => 99000,
            'trial_days' => 0,
            'limits' => ['services' => 10, 'members' => 5],
        ],
        'STUDIO' => [
            'label' => 'Studio',
            'price_minor' => 249000,
            'trial_days' => 0,
            'limits' => ['services' => 25, 'members' => 15],
        ],
        'BUSINESS' => [
            'label' => 'Business',
            'price_minor' => 499000,
            'trial_days' => 0,
            'limits' => ['services' => -1, 'members' => -1],
        ],
    ],

    'guest_token_ttl_days' => 14,
    'invoice_due_days' => 7,
    'quotation_valid_days' => 14,
];
