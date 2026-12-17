export interface NavLink {
    title: string;
    href: string;
}

export const PRIMARY_TABS: NavLink[] = [
    { title: 'Home', href: '/dashboard' },
    { title: 'Transaksi', href: '/transactions' },
    { title: 'Anggaran', href: '/budgets' },
];

export const MORE_ITEMS: NavLink[] = [
    { title: 'Rekening', href: '/accounts' },
    { title: 'Tabungan', href: '/savings' },
    { title: 'Piutang & Utang', href: '/loans' },
    { title: 'Laporan', href: '/reports' },
    { title: 'Periode Keuangan', href: '/settings/financial-cycle' },
    { title: 'Kelola Kategori', href: '/categories' },
    { title: 'Pengaturan Akun', href: '/settings/profile' },
];

/** '/transactions?type=expense#x' menjadi '/transactions' */
export function pathOf(url: string): string {
    const index = url.search(/[?#]/);

    return index === -1 ? url : url.slice(0, index);
}

export function isActive(url: string, href: string): boolean {
    const path = pathOf(url);

    return path === href || path.startsWith(`${href}/`);
}