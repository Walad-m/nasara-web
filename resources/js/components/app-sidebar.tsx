import { Link, usePage } from '@inertiajs/react';
import { AlertTriangle, Bike, BrainCircuit, LayoutGrid, Stethoscope, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';
import type { NavItem } from '@/types';

const baseNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Nasara Home',
        href: '/',
        icon: LayoutGrid,
    },
    {
        title: 'Health Update',
        href: '/health/update',
        icon: Stethoscope,
    },
];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;

    const mainNavItems: NavItem[] = [
        ...baseNavItems,
        ...(auth?.user?.role === 'provider' || auth?.user?.role === 'admin'
            ? [{ title: 'Provider Queue', href: '/provider/queue', icon: Stethoscope }]
            : []),
        ...(auth?.user?.role === 'rider' || auth?.user?.role === 'admin'
            ? [{ title: 'Rider Queue', href: '/rider/queue', icon: Bike }]
            : []),
        ...(auth?.user?.role === 'admin'
            ? [{ title: 'Admin Alerts', href: '/admin/alerts', icon: AlertTriangle }]
            : []),
        ...(auth?.user?.role === 'admin'
            ? [{ title: 'AI Status', href: '/admin/ai-status', icon: BrainCircuit }]
            : []),
        ...(auth?.user?.role === 'admin'
            ? [{ title: 'Stakeholders', href: '/admin/stakeholders', icon: Users }]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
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
