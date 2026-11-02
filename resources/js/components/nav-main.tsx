import { Link } from '@inertiajs/react';

import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export type NavGroup = {
    /** Omitted for the first group, which reads as the primary destination set. */
    label?: string;
    items: NavItem[];
};

export function NavMain({ groups }: { groups: NavGroup[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <>
            {groups
                .filter((group) => group.items.length > 0)
                .map((group, index) => (
                    <SidebarGroup
                        key={group.label ?? `primary-${index}`}
                        className="px-3 py-0 first:pt-2"
                    >
                        {group.label && (
                            <SidebarGroupLabel className="h-7 px-2.5 text-[10px] font-semibold tracking-[0.14em] text-muted-foreground uppercase group-data-[collapsible=icon]:hidden">
                                {group.label}
                            </SidebarGroupLabel>
                        )}
                        <SidebarMenu className="gap-0.5">
                            {group.items.map((item) => {
                                const active = isCurrentUrl(item.href);

                                return (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={active}
                                            tooltip={{ children: item.title }}
                                            className="relative"
                                        >
                                            <Link href={item.href} prefetch>
                                                {active && (
                                                    <span
                                                        aria-hidden
                                                        className="absolute top-1/2 left-0 h-4 w-[2px] -translate-y-1/2 rounded-full bg-sidebar-primary"
                                                    />
                                                )}
                                                {item.icon && <item.icon />}
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
        </>
    );
}
