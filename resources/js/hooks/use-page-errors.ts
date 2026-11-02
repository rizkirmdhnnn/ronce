import { usePage } from '@inertiajs/react';

/**
 * Flatten Inertia's `errors` prop into a displayable list.
 *
 * Several console pages only rendered field-level errors for one or two
 * inputs, so business-rule rejections (slot conflict, invalid state
 * transition, invoice reconciliation) silently did nothing. This hook gives
 * every page a single place to surface those messages.
 */
export function usePageErrors(): string[] {
    const { errors } = usePage().props as {
        errors?: Record<string, string | undefined>;
    };

    if (!errors) {
        return [];
    }

    return Object.values(errors).filter(
        (message): message is string =>
            typeof message === 'string' && message.trim() !== '',
    );
}
