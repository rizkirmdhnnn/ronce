import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    ChartNoAxesColumn,
    Files,
    Inbox,
    LayoutDashboard,
    ReceiptText,
    Settings,
    Sparkles,
    UserRound,
    UsersRound,
    Wallet,
} from 'lucide-react';

import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { WorkspaceSwitcher } from '@/components/workspace-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { CurrentWorkspace, NavItem } from '@/types';

export function AppSidebar() {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace | null;
        permissions: string[];
    };

    const can = (capability: string) =>
        permissions.includes('*') || permissions.includes(capability);

    const base = currentWorkspace ? `/w/${currentWorkspace.slug}` : '';

    const mainNavItems: NavItem[] = currentWorkspace
        ? [
              {
                  title: 'Ikhtisar',
                  href: `${base}/dashboard`,
                  icon: LayoutDashboard,
              },
              ...(can('inquiry.view')
                  ? [
                        {
                            title: 'Kotak masuk',
                            href: `${base}/inquiries`,
                            icon: Inbox,
                        } as NavItem,
                    ]
                  : []),
              ...(can('booking.view')
                  ? [
                        {
                            title: 'Booking',
                            href: `${base}/bookings`,
                            icon: CalendarDays,
                        } as NavItem,
                    ]
                  : []),
              ...(can('customer.view')
                  ? [
                        {
                            title: 'Pelanggan',
                            href: `${base}/customers`,
                            icon: UserRound,
                        } as NavItem,
                    ]
                  : []),
              ...(can('job.view.all') || can('job.view.assigned')
                  ? [
                        {
                            title: 'Pekerjaan',
                            href: `${base}/jobs`,
                            icon: Files,
                        } as NavItem,
                    ]
                  : []),
              ...(can('calendar.view')
                  ? [
                        {
                            title: 'Kalender',
                            href: `${base}/calendar`,
                            icon: CalendarDays,
                        } as NavItem,
                    ]
                  : []),
              ...(can('invoice.view')
                  ? [
                        {
                            title: 'Keuangan',
                            href: `${base}/invoices`,
                            icon: ReceiptText,
                        } as NavItem,
                    ]
                  : []),
              ...(can('payment.record') || can('payment.verify')
                  ? [
                        {
                            title: 'Pembayaran',
                            href: `${base}/payments`,
                            icon: Wallet,
                        } as NavItem,
                    ]
                  : []),
              ...(can('service.view')
                  ? [
                        {
                            title: 'Layanan',
                            href: `${base}/services`,
                            icon: Sparkles,
                        } as NavItem,
                    ]
                  : []),
              ...(can('workspace.member.manage')
                  ? [
                        {
                            title: 'Tim',
                            href: `${base}/team`,
                            icon: UsersRound,
                        } as NavItem,
                    ]
                  : []),
              ...(can('report.view')
                  ? [
                        {
                            title: 'Laporan',
                            href: `${base}/reports`,
                            icon: ChartNoAxesColumn,
                        } as NavItem,
                    ]
                  : []),
              ...(can('workspace.update') ||
              can('workspace.member.manage') ||
              can('workspace.subscription.manage')
                  ? [
                        {
                            title: 'Pengaturan',
                            href: `${base}/settings`,
                            icon: Settings,
                        } as NavItem,
                    ]
                  : []),
          ]
        : [
              {
                  title: 'Semua workspace',
                  href: '/workspaces',
                  icon: LayoutDashboard,
              },
          ];

    const footerNavItems: NavItem[] = currentWorkspace
        ? []
        : [
              {
                  title: 'Pengaturan akun',
                  href: '/settings/profile',
                  icon: Settings,
              },
          ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/workspaces" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <div className="px-2 pb-1 group-data-[collapsible=icon]:hidden">
                    <WorkspaceSwitcher />
                </div>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
