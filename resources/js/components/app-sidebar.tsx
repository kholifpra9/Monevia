import { Link } from '@inertiajs/react';
import { ArrowLeftRight, BookOpen, Calculator, File, FolderGit2, HandCoins, LayoutGrid, PiggyBank, Sliders, Tags, Wallet } from 'lucide-react';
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
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {   title: 'Rekening', 
        href: '/accounts', 
        icon: Wallet ,
    },
    {   title: 'Transaksi', 
        href: '/transactions',
        icon: ArrowLeftRight ,
    },
    {   title: 'Anggaran', 
        href: '/budgets',
        icon: Calculator ,
    },
    {   title: 'Tabungan', 
        href: '/savings',
        icon: PiggyBank ,
    },
    {   title: 'Utang & Piutang', 
        href: '/loans',
        icon: HandCoins ,
    },
    {   title: 'Laporan', 
        href: '/reports',
        icon: File ,
    },
    {   title: 'Kelola Kategori',
        href: '/categories', 
        icon: Tags
    },
    {   title: 'Pengaturan', 
        href: '/settings/',
        icon: Sliders
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Pengaturan',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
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