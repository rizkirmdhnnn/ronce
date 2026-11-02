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
    SidebarSeparator,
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

    /*
     * Grouped by the job the user is doing, not by database table. A studio
     * owner opens "Operasional" to run the day and "Keuangan" when money is
     * involved, so the split follows that intent.
     */
    const navGroups = currentWorkspace
        ? [
              {
                  items: [
                      {
                          title: 'Ikhtisar',
                          href: `${base}/dashboard`,
                          icon: LayoutDashboard,
                      },
                  ] as NavItem[],
              },
              {
                  label: 'Operasional',
                  items: [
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
                      ...(can('calendar.view')
                          ? [
                                {
                                    title: 'Kalender',
                                    href: `${base}/calendar`,
                                    icon: CalendarDays,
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
                      ...(can('customer.view')
                          ? [
                                {
                                    title: 'Pelanggan',
                                    href: `${base}/customers`,
                                    icon: UserRound,
                                } as NavItem,
                            ]
                          : []),
                  ],
              },
              {
                  label: 'Keuangan',
                  items: [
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
                      ...(can('report.view')
                          ? [
                                {
                                    title: 'Laporan',
                                    href: `${base}/reports`,
                                    icon: ChartNoAxesColumn,
                                } as NavItem,
                            ]
                          : []),
                  ],
              },
              {
                  label: 'Kelola',
                  items: [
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
                  ],
              },
          ]
        : [
              {
                  items: [
                      {
                          title: 'Semua workspace',
                          href: '/workspaces',
                          icon: LayoutDashboard,
                      },
                  ] as NavItem[],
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
            <SidebarHeader className="gap-3 px-3 pt-3 pb-1">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="px-1.5 hover:bg-transparent"
                        >
                            <Link href="/workspaces" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <div className="group-data-[collapsible=icon]:hidden">
                    <WorkspaceSwitcher />
                </div>
                <SidebarSeparator className="mx-0 group-data-[collapsible=icon]:hidden" />
            </SidebarHeader>

            <SidebarContent className="gap-4 pb-2">
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter className="gap-1 px-3 pb-3">
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
