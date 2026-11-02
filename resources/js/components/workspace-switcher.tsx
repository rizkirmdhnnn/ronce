import { Link, router, usePage } from '@inertiajs/react';
import { Building2, Check, ChevronsUpDown, Plus } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { CurrentWorkspace, WorkspaceSummary } from '@/types';

export function WorkspaceSwitcher() {
    const { currentWorkspace, workspaces } = usePage().props as {
        currentWorkspace: CurrentWorkspace | null;
        workspaces: WorkspaceSummary[];
    };

    if (!currentWorkspace) {
        return (
            <Button variant="outline" asChild className="w-full justify-start">
                <Link href="/workspaces">
                    <Building2 className="size-4" />
                    Pilih workspace
                </Link>
            </Button>
        );
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="flex w-full items-center gap-2 rounded-lg border border-sidebar-border bg-white/5 px-2.5 py-2 text-left transition hover:bg-white/10"
                >
                    <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-sidebar-primary text-xs font-bold text-sidebar-primary-foreground">
                        {currentWorkspace.name.slice(0, 2).toUpperCase()}
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-sm font-medium text-sidebar-foreground">
                            {currentWorkspace.name}
                        </span>
                        <span className="block truncate text-[11px] text-sidebar-foreground/60">
                            {currentWorkspace.role_label}
                        </span>
                    </span>
                    <ChevronsUpDown className="size-4 shrink-0 text-sidebar-foreground/60" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-64">
                <DropdownMenuLabel>Workspace Anda</DropdownMenuLabel>
                {workspaces.map((workspace) => (
                    <DropdownMenuItem
                        key={workspace.id}
                        onSelect={() =>
                            router.visit(`/w/${workspace.slug}/dashboard`)
                        }
                        className="cursor-pointer"
                    >
                        <span className="flex size-7 items-center justify-center rounded-md bg-secondary text-[10px] font-bold">
                            {workspace.name.slice(0, 2).toUpperCase()}
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className="block truncate text-sm">
                                {workspace.name}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {workspace.role_label}
                            </span>
                        </span>
                        {workspace.id === currentWorkspace.id && (
                            <Check className="size-4 text-primary" />
                        )}
                    </DropdownMenuItem>
                ))}
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href="/workspaces" className="cursor-pointer">
                        <Building2 className="size-4" /> Semua workspace
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <Link href="/workspaces/create" className="cursor-pointer">
                        <Plus className="size-4" /> Buat workspace baru
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
