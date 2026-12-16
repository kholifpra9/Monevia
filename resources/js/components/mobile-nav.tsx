import { Link, usePage } from '@inertiajs/react';
import { ArrowLeftRight, LayoutGrid, Menu, Plus, Target } from 'lucide-react';
import { useState, type ComponentType } from 'react';

import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { useInstallPrompt } from '@/hooks/use-install-prompt';
import { isActive, MORE_ITEMS, pathOf, PRIMARY_TABS } from '@/lib/nav';
import { cn } from '@/lib/utils';

const ICONS: Record<string, ComponentType<{ className?: string }>> = {
    '/dashboard': LayoutGrid,
    '/transactions': ArrowLeftRight,
    '/budgets': Target,
};

const TAB_CLASS = 'flex min-h-14 w-full flex-col items-center justify-center gap-0.5 text-[11px] font-medium';

function TabLink({ href, title, active }: { href: string; title: string; active: boolean }) {
    const Icon = ICONS[href];

    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            className={cn(TAB_CLASS, active ? 'text-primary' : 'text-muted-foreground')}
        >
            <Icon className="size-5" aria-hidden />
            {title}
        </Link>
    );
}

function MoreSheet({ url }: { url: string }) {
    const [open, setOpen] = useState(false);
    const { canInstall, showIosHint, install } = useInstallPrompt();
    const active = MORE_ITEMS.some((item) => isActive(url, item.href));

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger asChild>
                <button type="button" className={cn(TAB_CLASS, active ? 'text-primary' : 'text-muted-foreground')}>
                    <Menu className="size-5" aria-hidden />
                    Lainnya
                </button>
            </SheetTrigger>

            <SheetContent side="bottom" className="max-h-[80dvh] overflow-y-auto pb-[calc(1rem+env(safe-area-inset-bottom))]">
                <SheetHeader>
                    <SheetTitle>Menu</SheetTitle>
                    <SheetDescription className="sr-only">Menu lainnya</SheetDescription>
                </SheetHeader>

                <ul className="flex flex-col px-4">
                    {MORE_ITEMS.map((item) => (
                        <li key={item.href}>
                            <Link
                                href={item.href}
                                onClick={() => setOpen(false)}
                                aria-current={isActive(url, item.href) ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-12 items-center border-b text-sm',
                                    isActive(url, item.href) && 'font-semibold text-primary',
                                )}
                            >
                                {item.title}
                            </Link>
                        </li>
                    ))}
                </ul>

                {(canInstall || showIosHint) && (
                    <div className="flex flex-col gap-2 px-4 pt-4">
                        {canInstall && (
                            <Button variant="outline" className="h-11 w-full" onClick={install}>
                                Pasang Aplikasi
                            </Button>
                        )}
                        {showIosHint && !canInstall && (
                            <p className="text-xs text-muted-foreground">
                                Untuk memasang di iPhone: ketuk tombol Bagikan di Safari, lalu pilih Tambah ke Layar Utama.
                            </p>
                        )}
                    </div>
                )}
            </SheetContent>
        </Sheet>
    );
}

export function MobileNav() {
    const { url } = usePage();
    const [home, transactions, budgets] = PRIMARY_TABS;

    // Tombol catat tidak perlu muncul di halaman form transaksi itu sendiri
    const hideQuickAdd = /^\/transactions\/(create|[0-9a-f-]{36}\/edit)/.test(pathOf(url));

    return (
        <nav
            aria-label="Navigasi utama"
            className="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
        >
            <ul className="grid grid-cols-5 items-end">
                <li>
                    <TabLink {...home} active={isActive(url, home.href)} />
                </li>
                <li>
                    <TabLink {...transactions} active={isActive(url, transactions.href)} />
                </li>
                <li className="flex justify-center">
                    {!hideQuickAdd && (
                        <Link
                            href="/transactions/create"
                            aria-label="Catat transaksi"
                            className="-mt-6 grid size-14 place-items-center rounded-full bg-primary text-primary-foreground shadow-lg outline-offset-2 focus-visible:outline-2"
                        >
                            <Plus className="size-6" aria-hidden />
                        </Link>
                    )}
                </li>
                <li>
                    <TabLink {...budgets} active={isActive(url, budgets.href)} />
                </li>
                <li>
                    <MoreSheet url={url} />
                </li>
            </ul>
        </nav>
    );
}