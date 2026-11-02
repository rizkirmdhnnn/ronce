import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function Panel({
    title,
    description,
    actions,
    children,
    className,
}: {
    title?: string;
    description?: string;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'rounded-xl border border-border bg-card text-card-foreground shadow-sm',
                className,
            )}
        >
            {(title || actions) && (
                <div className="flex flex-col gap-2 border-b border-border/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        {title && (
                            <h2 className="text-sm font-semibold">{title}</h2>
                        )}
                        {description && (
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                    {actions && (
                        <div className="flex items-center gap-2">{actions}</div>
                    )}
                </div>
            )}
            {children}
        </section>
    );
}
