import type { LucideIcon } from 'lucide-react';

export function StatCard({
    label,
    value,
    hint,
    icon: Icon,
    href,
}: {
    label: string;
    value: string | number;
    hint?: string;
    icon?: LucideIcon;
    href?: string;
}) {
    const content = (
        <div className="rounded-xl border border-border bg-white p-5 shadow-sm transition hover:border-primary/30">
            <div className="flex items-start justify-between gap-3">
                <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                    {label}
                </p>
                {Icon && (
                    <span className="flex size-8 items-center justify-center rounded-lg bg-secondary text-primary">
                        <Icon className="size-4" />
                    </span>
                )}
            </div>
            <p className="mt-3 text-2xl font-semibold tracking-tight">
                {value}
            </p>
            {hint && (
                <p className="mt-1 text-xs text-muted-foreground">{hint}</p>
            )}
        </div>
    );

    return href ? <a href={href}>{content}</a> : content;
}
