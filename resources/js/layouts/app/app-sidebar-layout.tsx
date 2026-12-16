import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { MobileNav } from '@/components/mobile-nav';
import type { AppLayoutProps, BreadcrumbItem } from '@/types';
import { PropsWithChildren } from 'react';

export default function AppSidebarLayout({ 
    children, 
    breadcrumbs = [], 
}: PropsWithChildren<{ breadcrumbs?: BreadcrumbItem[] }>) {
    return (
        <>
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-background focus:px-3 focus:py-2 focus:shadow"
            >
                Lewati ke konten
            </a>

            <AppShell variant="sidebar">
                <AppSidebar />
                <AppContent variant="sidebar" className="overflow-x-hidden">
                    <AppSidebarHeader breadcrumbs={breadcrumbs} />
                    {/* pb: ruang untuk bottom nav (tinggi 3.5rem + tombol timbul + safe area) */}
                    <div id="main" tabIndex={-1} className="pb-[calc(5.5rem+env(safe-area-inset-bottom))] outline-none md:pb-0">
                        {children}
                    </div>
                </AppContent>
                <MobileNav />
            </AppShell>
        </>
    );
}
