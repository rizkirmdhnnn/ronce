import { cn } from '@/lib/utils';

const success = new Set([
    'ACCEPTED',
    'ACTIVE',
    'CONFIRMED',
    'CONVERTED',
    'COMPLETED',
    'DELIVERED',
    'PAID',
    'VERIFIED',
    'PUBLISHED',
    'CUSTOMER_SHARED',
]);

const danger = new Set([
    'REJECTED',
    'CANCELLED',
    'OVERDUE',
    'VOID',
    'FAILED',
    'REMOVED',
    'ARCHIVED',
]);

const warning = new Set([
    'NEW',
    'UNDER_REVIEW',
    'NEEDS_INFORMATION',
    'PENDING_REVIEW',
    'PENDING_PAYMENT',
    'AWAITING_CUSTOMER',
    'PENDING_VERIFICATION',
    'PARTIALLY_PAID',
    'PARTIALLY_REFUNDED',
    'IN_REVIEW',
    'ON_HOLD',
    'RESCHEDULE_REQUESTED',
    'PAST_DUE',
    'GRACE',
]);

const info = new Set([
    'QUOTED',
    'SENT',
    'VIEWED',
    'DRAFT',
    'ISSUED',
    'IN_PROGRESS',
    'PREPARATION',
    'NOT_STARTED',
    'TRIAL',
    'STARTER',
    'STUDIO',
    'BUSINESS',
    'SUPERSEDED',
]);

export function StatusBadge({
    status,
    label,
    className,
}: {
    status: string;
    label?: string;
    className?: string;
}) {
    const tone = success.has(status)
        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
        : danger.has(status)
          ? 'border-red-200 bg-red-50 text-red-700'
          : warning.has(status)
            ? 'border-amber-200 bg-amber-50 text-amber-800'
            : info.has(status)
              ? 'border-sky-200 bg-sky-50 text-sky-800'
              : 'border-border bg-muted text-muted-foreground';

    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium whitespace-nowrap',
                tone,
                className,
            )}
        >
            {label ?? status.replaceAll('_', ' ')}
        </span>
    );
}
