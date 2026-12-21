import { useEffect, useState, type PropsWithChildren } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, MoreHorizontal, X } from 'lucide-react';
import { MoneviaIcon, MoneviaLogo } from '@/components/app-logo';
import {
    BellIcon,
    BudgetIcon,
    CardIcon,
    EyeIcon,
    EyeOffIcon,
    HomeIcon,
    LoanIcon,
    MoonIcon,
    PlusIcon,
    ReportIcon,
    SettingsIcon,
    ShieldFundIcon,
    SunIcon,
    TagIcon,
    TransferIcon,
} from '@/components/monevia-icons';
import { formatIDR, PrivacyProvider, usePrivacy } from '@/components/monevia-privacy';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import type { BudgetItem } from '@/types/finance';

interface SharedUser {
    name?: string;
    email?: string;
}

interface SharedProps {
    auth?: { user?: SharedUser | null };
    budget_overview?: { items?: BudgetItem[] } | null;
    [key: string]: unknown;
}

const routeToUrl = (href: string | { url: string }): string =>
    typeof href === 'string' ? href : href.url;

const normalizePath = (url: string): string =>
    url.split('?')[0].replace(/\/+$/, '') || '/';

function useAppearanceSync() {
    const [dark, setDark] = useState(false);

    useEffect(() => {
        setDark(document.documentElement.classList.contains('dark'));
    }, []);

    const toggleDark = () => {
        setDark((prev) => {
            const next = !prev;
            const mode = next ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', next);
            try {
                localStorage.setItem('appearance', mode);
                document.cookie = `appearance=${mode};path=/;max-age=31536000;SameSite=Lax`;
            } catch {
                // ignore storage errors
            }
            return next;
        });
    };

    return { dark, toggleDark };
}

function AmbientMesh() {
    return (
        <div className="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div className="absolute inset-0 bg-mv-pearl transition-colors duration-300 dark:bg-mv-midnight" />
            <div className="absolute -right-24 -top-28 size-110 rounded-full bg-[#FFECE6] blur-[110px] dark:bg-mv-coral/12" />
            <div className="absolute -bottom-24 -left-24 size-115 rounded-full bg-[#E3EEF9] blur-[110px] dark:bg-mv-navy/70" />
            <div className="absolute right-1/3 top-1/2 size-85 rounded-full bg-[#E8F6F4]/70 blur-[120px] dark:bg-mv-teal/10" />
        </div>
    );
}

function AppShellInner({ children, breadcrumbs = [] }: PropsWithChildren<{ breadcrumbs?: BreadcrumbItem[] }>) {
    const page = usePage<SharedProps>();
    const { masked, toggleMasked } = usePrivacy();
    const { dark, toggleDark } = useAppearanceSync();

    const [moreOpen, setMoreOpen] = useState(false);
    const [notifOpen, setNotifOpen] = useState(false);

    const dashboardHref = routeToUrl(dashboard());
    const currentPath = normalizePath(page.url);
    const user = page.props.auth?.user;
    const displayName = user?.name || 'Pengguna';
    const firstName = displayName.trim().split(/\s+/)[0] || 'Kamu';

    const overbudgetAlerts = (page.props.budget_overview?.items ?? []).filter(
        (b) => b.overbudget > 0 || b.used > b.budget,
    );
    const alertCount = overbudgetAlerts.length;

    const navItems = [
        { href: dashboardHref, label: 'Beranda', icon: HomeIcon },
        { href: '/transactions', label: 'Transaksi', icon: TransferIcon },
        { href: '/accounts', label: 'Rekening', icon: CardIcon },
        { href: '/budgets', label: 'Anggaran', icon: BudgetIcon, dot: alertCount > 0 },
        { href: '/savings', label: 'Dana Aman', icon: ShieldFundIcon },
        { href: '/loans', label: 'Pinjaman', icon: LoanIcon },
        { href: '/reports', label: 'Laporan', icon: ReportIcon },
        { href: '/categories', label: 'Kategori', icon: TagIcon },
        { href: '/settings', label: 'Pengaturan', icon: SettingsIcon },
    ];

    const isRouteActive = (href: string) => {
        const target = normalizePath(href);
        if (target === normalizePath(dashboardHref) || target === '/') {
            return currentPath === normalizePath(dashboardHref) || currentPath === '/';
        }
        return currentPath === target || currentPath.startsWith(`${target}/`);
    };

    const pageTitle =
        breadcrumbs[breadcrumbs.length - 1]?.title ||
        navItems.find((item) => isRouteActive(item.href))?.label ||
        'Monevia';

    useEffect(() => {
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                setMoreOpen(false);
                setNotifOpen(false);
                return;
            }
            const tag = (document.activeElement as HTMLElement | null)?.tagName;
            const editable = (document.activeElement as HTMLElement | null)?.isContentEditable;
            if (
                (e.key === 'n' || e.key === 'N') &&
                !e.ctrlKey &&
                !e.metaKey &&
                !e.altKey &&
                !editable &&
                !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag ?? '')
            ) {
                e.preventDefault();
                router.visit('/transactions/create');
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const isMoreActive =
        moreOpen ||
        ['/accounts', '/savings', '/loans', '/reports', '/categories', '/settings'].some(isRouteActive);

    return (
        <div className="font-monevia relative flex min-h-screen flex-col text-mv-navy dark:text-[#F4F7FB] lg:flex-row">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-xl focus:bg-mv-navy focus:px-3 focus:py-2 focus:text-white focus:shadow"
            >
                Lewati ke konten
            </a>

            <AmbientMesh />

            {/* DESKTOP FROSTED GLASS SIDEBAR */}
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-65 flex-col border-r border-mv-navy/8 bg-white/65 backdrop-blur-2xl dark:border-white/10 dark:bg-[#0B1829]/75 lg:flex">
                <div className="flex h-18.5 items-center px-6">
                    <Link href={dashboard()} prefetch className="transition-transform hover:scale-[1.02]">
                        <MoneviaLogo mode="auto" size="md" />
                    </Link>
                </div>

                <nav className="no-scrollbar flex-1 space-y-1 overflow-y-auto px-4 py-2">
                    {navItems.map((it) => {
                        const Icon = it.icon;
                        const active = isRouteActive(it.href);
                        return (
                            <Link
                                key={it.href}
                                href={it.href}
                                prefetch
                                className={`flex w-full items-center justify-between rounded-2xl px-3.5 py-2.5 text-[13.5px] font-semibold transition-all ${
                                    active
                                        ? 'bg-mv-navy text-white shadow-[0_8px_20px_-6px_rgba(18,48,82,0.45)]'
                                        : 'text-slate-500 hover:bg-mv-navy/5 hover:text-mv-navy dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white'
                                }`}
                            >
                                <span className="flex items-center gap-3">
                                    <Icon className="size-4.5" />
                                    {it.label}
                                </span>
                                {(active || it.dot) && (
                                    <span className="size-2 rounded-full bg-mv-coral shadow-[0_0_8px_rgba(255,107,71,0.7)]" />
                                )}
                            </Link>
                        );
                    })}
                </nav>

                <div className="space-y-3 p-4">
                    <Link
                        href="/transactions/create"
                        className="flex w-full items-center justify-center gap-2 rounded-2xl bg-mv-coral py-3 text-[13.5px] font-bold text-white shadow-[0_10px_24px_-6px_rgba(255,107,71,0.55)] transition hover:bg-mv-coral-hover active:scale-[0.98]"
                    >
                        <PlusIcon className="size-4" /> Catat Transaksi
                    </Link>

                    <div className="mv-glass-soft flex items-center justify-between rounded-2xl p-3">
                        <div className="flex min-w-0 items-center gap-2.5">
                            <MoneviaIcon mode="auto" className="size-9 shrink-0" />
                            <div className="min-w-0">
                                <div className="truncate text-[12.5px] font-bold">{displayName}</div>
                                <div className="truncate text-[10.5px] text-slate-500 dark:text-slate-400">
                                    {user?.email || 'Monevia Account'}
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={toggleDark}
                            className="cursor-pointer rounded-xl p-2 transition hover:bg-mv-navy/10 dark:hover:bg-white/10"
                            title={dark ? 'Mode Terang' : 'Mode Gelap'}
                            aria-label="Toggle tema"
                        >
                            {dark ? <SunIcon className="size-4" /> : <MoonIcon className="size-4" />}
                        </button>
                    </div>

                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl py-1.5 text-[11.5px] font-semibold text-slate-500 transition hover:text-mv-coral dark:text-slate-400"
                    >
                        <LogOut className="size-3.5" /> Keluar
                    </Link>
                </div>
            </aside>

            {/* MAIN CONTENT SHELL */}
            <div className="flex min-h-screen w-full flex-1 flex-col overflow-x-hidden lg:pl-65">
                <header className="sticky top-0 z-20 h-16 border-b border-mv-navy/8 bg-mv-pearl/75 backdrop-blur-xl dark:border-white/10 dark:bg-mv-midnight/75">
                    <div className="mx-auto flex h-full max-w-7xl items-center justify-between gap-2 px-4 sm:px-6">
                        <div className="flex min-w-0 items-center gap-2.5">
                            <Link href={dashboard()} className="flex items-center lg:hidden">
                                <MoneviaLogo mode="auto" size="sm" />
                            </Link>
                            <div className="hidden lg:block">
                                <div className="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    Halo, {firstName}
                                </div>
                                <div className="text-base font-extrabold leading-tight tracking-tight">
                                    {pageTitle}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                onClick={toggleMasked}
                                className="mv-glass-soft cursor-pointer rounded-xl p-2 transition"
                                title={masked ? 'Tampilkan saldo' : 'Sembunyikan saldo'}
                                aria-label={masked ? 'Tampilkan saldo' : 'Sembunyikan saldo'}
                            >
                                {masked ? <EyeOffIcon className="size-4" /> : <EyeIcon className="size-4" />}
                            </button>

                            <button
                                type="button"
                                onClick={toggleDark}
                                className="mv-glass-soft cursor-pointer rounded-xl p-2 transition lg:hidden"
                                title={dark ? 'Mode Terang' : 'Mode Gelap'}
                                aria-label="Ganti tema"
                            >
                                {dark ? <SunIcon className="size-4" /> : <MoonIcon className="size-4" />}
                            </button>

                            <div className="relative">
                                <button
                                    type="button"
                                    onClick={() => setNotifOpen((o) => !o)}
                                    className="mv-glass-soft relative cursor-pointer rounded-xl p-2 transition"
                                    title="Notifikasi"
                                    aria-label="Notifikasi"
                                >
                                    <BellIcon className="size-4" />
                                    {alertCount > 0 && (
                                        <span className="absolute -right-0.5 -top-0.5 flex size-4 items-center justify-center rounded-full bg-mv-coral text-[9px] font-bold text-white">
                                            {alertCount}
                                        </span>
                                    )}
                                </button>
                                {notifOpen && (
                                    <div className="mv-glass absolute right-0 z-40 mt-2 w-72 space-y-2.5 rounded-2xl p-4">
                                        <div className="flex items-center justify-between text-xs font-bold">
                                            <span>Notifikasi</span>
                                            <button type="button" onClick={() => setNotifOpen(false)} className="cursor-pointer">
                                                <X className="size-3.5" />
                                            </button>
                                        </div>
                                        {overbudgetAlerts.map((b) => (
                                            <Link
                                                key={b.category_id}
                                                href="/budgets"
                                                onClick={() => setNotifOpen(false)}
                                                className="block rounded-xl border border-mv-coral/25 bg-mv-coral-tint p-2.5 text-[11.5px] dark:bg-mv-coral/15"
                                            >
                                                <div className="font-bold text-mv-coral">{b.category_name} Overbudget</div>
                                                <div className="text-slate-500 dark:text-slate-400">
                                                    Melewati anggaran sebesar{' '}
                                                    {formatIDR(b.overbudget > 0 ? b.overbudget : b.used - b.budget, masked)}.
                                                </div>
                                            </Link>
                                        ))}
                                        {alertCount === 0 && (
                                            <>
                                                <div className="py-1 text-xs text-slate-500 dark:text-slate-400">
                                                    Semua aman terkendali di halaman ini.
                                                </div>
                                                <div className="grid grid-cols-2 gap-2">
                                                    <Link
                                                        href="/budgets"
                                                        onClick={() => setNotifOpen(false)}
                                                        className="mv-glass-soft rounded-xl p-2 text-center text-[11.5px] font-bold transition hover:border-mv-coral/40"
                                                    >
                                                        Cek Anggaran
                                                    </Link>
                                                    <Link
                                                        href="/loans"
                                                        onClick={() => setNotifOpen(false)}
                                                        className="mv-glass-soft rounded-xl p-2 text-center text-[11.5px] font-bold transition hover:border-mv-coral/40"
                                                    >
                                                        Cek Pinjaman
                                                    </Link>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                )}
                            </div>

                            <Link
                                href="/transactions/create"
                                className="hidden items-center gap-1.5 rounded-full bg-mv-coral px-3.5 py-2 text-xs font-bold text-white shadow-[0_6px_16px_-4px_rgba(255,107,71,0.5)] transition hover:bg-mv-coral-hover sm:inline-flex"
                            >
                                <PlusIcon className="size-3.5" /> Catat
                            </Link>
                        </div>
                    </div>
                </header>

                <main
                    id="main"
                    tabIndex={-1}
                    className="mx-auto w-full max-w-7xl flex-1 px-4 py-5 pb-[calc(6.25rem+env(safe-area-inset-bottom))] outline-none sm:px-6 lg:pb-10"
                >
                    {children}
                </main>
            </div>

            {/* MOBILE FLOATING FROSTED DOCK */}
            <nav className="fixed inset-x-3 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] z-30 lg:hidden">
                <div className="mv-glass mx-auto grid max-w-md grid-cols-5 items-center rounded-[28px] px-2 py-1.5">
                    {[
                        { id: 'dashboard', href: dashboardHref, label: 'Beranda', icon: HomeIcon },
                        { id: 'transactions', href: '/transactions', label: 'Transaksi', icon: TransferIcon },
                        { id: 'add', center: true },
                        { id: 'budgets', href: '/budgets', label: 'Anggaran', icon: BudgetIcon, dot: alertCount > 0 },
                        { id: 'more', label: 'Lainnya', icon: MoreHorizontal },
                    ].map((it) => {
                        if ('center' in it && it.center) {
                            return (
                                <div key="add" className="flex justify-center">
                                    <Link
                                        href="/transactions/create"
                                        className="-mt-7 flex size-14 items-center justify-center rounded-2xl border-2 border-white/75 bg-mv-coral text-white shadow-[0_12px_26px_-4px_rgba(255,107,71,0.65)] transition hover:bg-mv-coral-hover active:scale-95"
                                        aria-label="Catat Transaksi"
                                    >
                                        <PlusIcon className="size-6" />
                                    </Link>
                                </div>
                            );
                        }

                        const Icon = it.icon!;
                        const active = it.id === 'more' ? isMoreActive : isRouteActive(it.href!);

                        if (it.id === 'more') {
                            return (
                                <button
                                    key="more"
                                    type="button"
                                    onClick={() => setMoreOpen(true)}
                                    className={`flex cursor-pointer flex-col items-center py-1.5 transition ${
                                        active ? 'text-mv-navy dark:text-white' : 'text-slate-500 dark:text-slate-400'
                                    }`}
                                >
                                    <div className="relative">
                                        <Icon className="size-5" />
                                        {active && <span className="absolute -right-0.5 -top-0.5 size-1.5 rounded-full bg-mv-coral" />}
                                    </div>
                                    <span className="mt-0.5 text-[10px] font-bold">{it.label}</span>
                                </button>
                            );
                        }

                        return (
                            <Link
                                key={it.id}
                                href={it.href!}
                                prefetch
                                className={`flex flex-col items-center py-1.5 transition ${
                                    active ? 'text-mv-navy dark:text-white' : 'text-slate-500 dark:text-slate-400'
                                }`}
                            >
                                <div className="relative">
                                    <Icon className="size-5" />
                                    {(active || it.dot) && <span className="absolute -right-0.5 -top-0.5 size-1.5 rounded-full bg-mv-coral" />}
                                </div>
                                <span className="mt-0.5 text-[10px] font-bold">{it.label}</span>
                            </Link>
                        );
                    })}
                </div>
            </nav>

            {/* MOBILE MORE DRAWER */}
            {moreOpen && (
                <div
                    className="fixed inset-0 z-40 flex items-end bg-mv-midnight/45 backdrop-blur-sm lg:hidden"
                    onClick={() => setMoreOpen(false)}
                >
                    <div
                        className="mv-glass w-full space-y-4 rounded-t-[28px] p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between">
                            <MoneviaLogo mode="auto" size="sm" />
                            <button type="button" onClick={() => setMoreOpen(false)} className="cursor-pointer p-1">
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="grid grid-cols-2 gap-2.5">
                            {[
                                { href: '/accounts', label: 'Rekening', sub: 'Kartu & saldo', icon: CardIcon },
                                { href: '/savings', label: 'Dana Aman', sub: 'Protected funds', icon: ShieldFundIcon },
                                { href: '/loans', label: 'Pinjaman', sub: 'Utang & piutang', icon: LoanIcon },
                                { href: '/reports', label: 'Laporan', sub: 'Grafik & rekonsiliasi', icon: ReportIcon },
                                { href: '/categories', label: 'Kategori', sub: 'Kelola kategori', icon: TagIcon },
                                { href: '/settings', label: 'Pengaturan', sub: 'Periode & profil', icon: SettingsIcon },
                            ].map((m) => {
                                const Icon = m.icon;
                                return (
                                    <Link
                                        key={m.href}
                                        href={m.href}
                                        onClick={() => setMoreOpen(false)}
                                        className="mv-glass-soft flex flex-col gap-1 rounded-2xl p-3.5 text-left transition hover:border-mv-coral/40"
                                    >
                                        <Icon className="size-4 text-mv-coral" />
                                        <div className="mt-1 text-[13px] font-bold">{m.label}</div>
                                        <div className="text-[11px] text-slate-500 dark:text-slate-400">{m.sub}</div>
                                    </Link>
                                );
                            })}
                        </div>

                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            onClick={() => setMoreOpen(false)}
                            className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-2xl bg-mv-coral/15 py-2.5 text-[12.5px] font-bold text-mv-coral"
                        >
                            <LogOut className="size-4" /> Keluar ({firstName})
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: PropsWithChildren<{ breadcrumbs?: BreadcrumbItem[] }>) {
    return (
        <PrivacyProvider>
            <AppShellInner breadcrumbs={breadcrumbs}>{children}</AppShellInner>
        </PrivacyProvider>
    );
}