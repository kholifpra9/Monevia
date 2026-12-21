import type { SVGProps } from 'react';

type IconProps = SVGProps<SVGSVGElement>;

const BaseIcon = ({ children, className = 'w-5 h-5', ...props }: IconProps) => (
    <svg
        viewBox="0 0 24 24"
        fill="none"
        className={`shrink-0 ${className}`}
        {...props}
    >
        {children}
    </svg>
);

// ============================================================================
// NAVIGATION ICONS (BOLD LAYERED / FILL)
// ============================================================================

export const HomeIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path
            d="M10.4 3.2C11.3 2.4 12.7 2.4 13.6 3.2L20.1 8.8C20.7 9.3 21 10.1 21 10.9V18C21 20 19.4 21.5 17.5 21.5H6.5C4.6 21.5 3 20 3 18V10.9C3 10.1 3.3 9.3 3.9 8.8L10.4 3.2Z"
            fill="currentColor"
            fillOpacity="0.22"
        />
        <path
            d="M9.5 15.5C9.5 14.1 10.6 13 12 13C13.4 13 14.5 14.1 14.5 15.5V21.5H9.5V15.5Z"
            fill="#FF6B47"
        />
        <circle cx="12" cy="8.5" r="1.8" fill="currentColor" />
    </BaseIcon>
);

export const TransferIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2.5" y="4" width="19" height="7" rx="3.5" fill="currentColor" fillOpacity="0.2" />
        <path d="M16.2 4.8L19.4 7.5L16.2 10.2C15.5 10.7 14.5 10.2 14.5 9.3V5.7C14.5 4.8 15.5 4.3 16.2 4.8Z" fill="currentColor" />
        <rect x="2.5" y="13" width="19" height="7" rx="3.5" fill="#FF6B47" fillOpacity="0.22" />
        <path d="M7.8 13.8L4.6 16.5L7.8 19.2C8.5 19.7 9.5 19.2 9.5 18.3V14.7C9.5 13.8 8.5 13.3 7.8 13.8Z" fill="#FF6B47" />
    </BaseIcon>
);

export const BudgetIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M11 3.5C6.3 3.9 2.5 7.9 2.5 12.8C2.5 17.9 6.6 22 11.7 22C16.6 22 20.6 18.2 21 13.5H12.5C11.7 13.5 11 12.8 11 12V3.5Z" fill="currentColor" />
        <path d="M13.5 2.5C17.8 2.9 21.1 6.2 21.5 10.5H14.5C13.9 10.5 13.5 10.1 13.5 9.5V2.5Z" fill="#FF6B47" />
    </BaseIcon>
);

export const WalletIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2" y="5" width="18.5" height="14.5" rx="4.5" fill="currentColor" />
        <path d="M6 5H17C18.1 5 19 5.9 19 7H6C5.4 7 5 6.6 5 6C5 5.4 5.4 5 6 5Z" fill="white" fillOpacity="0.25" />
        <rect x="13.5" y="9.5" width="8.5" height="5.5" rx="2.75" fill="#FF6B47" />
        <circle cx="16.2" cy="12.25" r="1.1" fill="white" />
    </BaseIcon>
);

export const CardIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2" y="4.5" width="20" height="15" rx="4" fill="currentColor" fillOpacity="0.22" />
        <path d="M2 8.5H22V10.8H2V8.5Z" fill="currentColor" />
        <rect x="5" y="13" width="5.5" height="3.8" rx="1.2" fill="#FF6B47" />
        <circle cx="16.5" cy="14.9" r="1.6" fill="currentColor" fillOpacity="0.6" />
        <circle cx="18.4" cy="14.9" r="1.6" fill="#FF6B47" />
    </BaseIcon>
);

export const ShieldFundIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 2.2L4.2 5.4C3.5 5.7 3 6.4 3 7.2V11.8C3 16.9 6.8 20.9 11.4 22.1C11.8 22.2 12.2 22.2 12.6 22.1C17.2 20.9 21 16.9 21 11.8V7.2C21 6.4 20.5 5.7 19.8 5.4L12 2.2Z" fill="currentColor" />
        <path d="M10.7 15.6C10.4 15.6 10.1 15.5 9.9 15.3L7.8 13.2C7.4 12.8 7.4 12.1 7.8 11.7C8.2 11.3 8.9 11.3 9.3 11.7L10.7 13.1L14.7 9.1C15.1 8.7 15.8 8.7 16.2 9.1C16.6 9.5 16.6 10.2 16.2 10.6L11.5 15.3C11.3 15.5 11 15.6 10.7 15.6Z" fill="#FF6B47" />
    </BaseIcon>
);

export const LoanIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <circle cx="8.5" cy="9.5" r="5.5" fill="currentColor" />
        <circle cx="8.5" cy="9.5" r="2" fill="white" fillOpacity="0.3" />
        <circle cx="15.5" cy="14.5" r="5.5" fill="#FF6B47" />
        <path d="M15.5 12.2V16.8M13.2 14.5H17.8" stroke="white" strokeWidth="1.8" strokeLinecap="round" />
    </BaseIcon>
);

export const ReportIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="3" y="11" width="4.8" height="10" rx="2" fill="currentColor" fillOpacity="0.3" />
        <rect x="9.6" y="3.5" width="4.8" height="17.5" rx="2" fill="#FF6B47" />
        <rect x="16.2" y="7.5" width="4.8" height="13.5" rx="2" fill="currentColor" />
    </BaseIcon>
);

export const SettingsIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="3" y="3" width="18" height="18" rx="6" fill="currentColor" fillOpacity="0.2" />
        <path d="M8.2 8.2L15.8 8.2M8.2 12L15.8 12M8.2 15.8L15.8 15.8" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
        <circle cx="10.2" cy="8.2" r="2.1" fill="#FF6B47" />
        <circle cx="14.5" cy="12" r="2.1" fill="currentColor" />
        <circle cx="11" cy="15.8" r="2.1" fill="#FF6B47" />
    </BaseIcon>
);

// ============================================================================
// ACTION & UI ICONS (BOLD)
// ============================================================================

export const PlusIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 4.5C12.8 4.5 13.5 5.2 13.5 6V10.5H18C18.8 10.5 19.5 11.2 19.5 12C19.5 12.8 18.8 13.5 18 13.5H13.5V18C13.5 18.8 12.8 19.5 12 19.5C11.2 19.5 10.5 18.8 10.5 18V13.5H6C5.2 13.5 4.5 12.8 4.5 12C4.5 11.2 5.2 10.5 6 10.5H10.5V6C10.5 5.2 11.2 4.5 12 4.5Z" fill="currentColor" />
    </BaseIcon>
);

export const ArrowInIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2.5" y="2.5" width="19" height="19" rx="6.5" fill="currentColor" fillOpacity="0.16" />
        <path d="M15.8 8.2L8.5 15.5M8.5 15.5H13.8M8.5 15.5V10.2" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round" />
    </BaseIcon>
);

export const ArrowOutIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2.5" y="2.5" width="19" height="19" rx="6.5" fill="#FF6B47" fillOpacity="0.16" />
        <path d="M8.2 15.8L15.5 8.5M15.5 8.5H10.2M15.5 8.5V13.8" stroke="#FF6B47" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round" />
    </BaseIcon>
);

export const EyeIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 5C7.2 5 3.3 8.1 2 12C3.3 15.9 7.2 19 12 19C16.8 19 20.7 15.9 22 12C20.7 8.1 16.8 5 12 5Z" fill="currentColor" fillOpacity="0.25" />
        <circle cx="12" cy="12" r="3.5" fill="currentColor" />
        <circle cx="13" cy="11" r="1" fill="#FF6B47" />
    </BaseIcon>
);

export const EyeOffIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 5C7.2 5 3.3 8.1 2 12C3.3 15.9 7.2 19 12 19C16.8 19 20.7 15.9 22 12C20.7 8.1 16.8 5 12 5Z" fill="currentColor" fillOpacity="0.18" />
        <path d="M4.5 4.5L19.5 19.5" stroke="#FF6B47" strokeWidth="2.5" strokeLinecap="round" />
    </BaseIcon>
);

export const SunIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <circle cx="12" cy="12" r="9" fill="#FF6B47" fillOpacity="0.2" />
        <circle cx="12" cy="12" r="5" fill="#FF6B47" />
    </BaseIcon>
);

export const MoonIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M19.8 14.3C18.6 18.2 15 21 10.7 21C5.6 21 1.5 16.9 1.5 11.8C1.5 7.5 4.3 3.9 8.2 2.7C8.9 2.5 9.5 3.2 9.2 3.9C8.6 5.1 8.3 6.4 8.3 7.8C8.3 12.2 11.8 15.7 16.2 15.7C17.2 15.7 18.2 15.5 19.1 15.1C19.8 14.8 20.1 13.6 19.8 14.3Z" fill="currentColor" />
        <circle cx="16.5" cy="6.5" r="1.8" fill="#FF6B47" />
    </BaseIcon>
);

export const BellIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 3C8.1 3 5 6.1 5 10V13.8L3.4 16.4C2.9 17.2 3.5 18.2 4.4 18.2H19.6C20.5 18.2 21.1 17.2 20.6 16.4L19 13.8V10C19 6.1 15.9 3 12 3Z" fill="currentColor" />
        <path d="M9.5 19.2C9.8 20.5 10.8 21.5 12 21.5C13.2 21.5 14.2 20.5 14.5 19.2H9.5Z" fill="#FF6B47" />
        <circle cx="17.5" cy="6" r="2.6" fill="#FF6B47" />
    </BaseIcon>
);

// ============================================================================
// CATEGORY ICONS (SOLID ARTISTIC / BULK)
// ============================================================================

export const FoodIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M4 11.5H20V12.5C20 16.9 16.4 20.5 12 20.5C7.6 20.5 4 16.9 4 12.5V11.5Z" fill="currentColor" />
        <path d="M7.5 8.5C7.5 6.6 9 5.5 9 5.5M12 8.5C12 6 13.5 4.5 13.5 4.5M16.5 8.5C16.5 6.6 18 5.5 18 5.5" stroke="#FF6B47" strokeWidth="2.2" strokeLinecap="round" />
    </BaseIcon>
);

export const FuelIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="3.5" y="3.5" width="11.5" height="17" rx="3" fill="currentColor" />
        <rect x="6" y="6.5" width="6.5" height="4.5" rx="1.2" fill="#FF6B47" />
        <path d="M15 7.5H17C18.7 7.5 20 8.8 20 10.5V16.5C20 17.6 19.1 18.5 18 18.5C16.9 18.5 16 17.6 16 16.5V12.5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
    </BaseIcon>
);

export const ShoppingIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M4.2 8.5H19.8L18.5 19C18.3 20.4 17.1 21.5 15.6 21.5H8.4C6.9 21.5 5.7 20.4 5.5 19L4.2 8.5Z" fill="currentColor" />
        <path d="M8.5 8.5V6.8C8.5 4.8 10.1 3.2 12 3.2C13.9 3.2 15.5 4.8 15.5 6.8V8.5" stroke="#FF6B47" strokeWidth="2.4" strokeLinecap="round" />
        <circle cx="12" cy="14" r="2.2" fill="#FF6B47" />
    </BaseIcon>
);

export const GameIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2" y="6" width="20" height="12" rx="6" fill="currentColor" />
        <path d="M7 10V14M5 12H9" stroke="white" strokeWidth="2.2" strokeLinecap="round" />
        <circle cx="15.5" cy="10.8" r="1.4" fill="#FF6B47" />
        <circle cx="17.8" cy="13.2" r="1.4" fill="#FF6B47" />
    </BaseIcon>
);

export const TransportIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M5.5 6C6 4.8 7.2 4 8.5 4H15.5C16.8 4 18 4.8 18.5 6L20.5 11H3.5L5.5 6Z" fill="currentColor" fillOpacity="0.3" />
        <rect x="2.5" y="10" width="19" height="8" rx="3" fill="currentColor" />
        <circle cx="7.5" cy="14" r="1.6" fill="#FF6B47" />
        <circle cx="16.5" cy="14" r="1.6" fill="#FF6B47" />
        <rect x="5" y="17.5" width="3.5" height="2.5" rx="1" fill="currentColor" />
        <rect x="15.5" y="17.5" width="3.5" height="2.5" rx="1" fill="currentColor" />
    </BaseIcon>
);

export const ReceiptIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M5 4C5 2.9 5.9 2 7 2H17C18.1 2 19 2.9 19 4V21.2C19 21.8 18.3 22.1 17.8 21.8L15 20L12 21.8L9 20L6.2 21.8C5.7 22.1 5 21.8 5 21.2V4Z" fill="currentColor" fillOpacity="0.22" />
        <rect x="8" y="6.5" width="8" height="2.2" rx="1.1" fill="currentColor" />
        <rect x="8" y="11" width="8" height="2.2" rx="1.1" fill="#FF6B47" />
        <rect x="8" y="15.5" width="5" height="2.2" rx="1.1" fill="currentColor" />
    </BaseIcon>
);

export const HealthIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 21C12 21 3.5 15.8 3.5 9.2C3.5 6.1 6 3.5 9 3.5C10.8 3.5 12 4.6 12 4.6C12 4.6 13.2 3.5 15 3.5C18 3.5 20.5 6.1 20.5 9.2C20.5 15.8 12 21 12 21Z" fill="currentColor" fillOpacity="0.22" />
        <path d="M12 8.5V14.5M9 11.5H15" stroke="#FF6B47" strokeWidth="2.8" strokeLinecap="round" />
    </BaseIcon>
);

export const EduIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M12 3.5L2 8.5L12 13.5L22 8.5L12 3.5Z" fill="currentColor" />
        <path d="M6 12V16.8C6 16.8 8.7 19.5 12 19.5C15.3 19.5 18 16.8 18 16.8V12L12 15L6 12Z" fill="currentColor" fillOpacity="0.3" />
        <circle cx="20.5" cy="14" r="2" fill="#FF6B47" />
    </BaseIcon>
);

export const SalaryIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M8.5 7V5.5C8.5 4.1 9.6 3 11 3H13C14.4 3 15.5 4.1 15.5 5.5V7" stroke="currentColor" strokeWidth="2.2" />
        <rect x="2.5" y="6.5" width="19" height="13.5" rx="4" fill="currentColor" />
        <rect x="2.5" y="11" width="19" height="3" fill="#FF6B47" />
        <rect x="10.2" y="10" width="3.6" height="5" rx="1.2" fill="white" />
    </BaseIcon>
);

export const GiftIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="3" y="9.5" width="18" height="11" rx="3" fill="currentColor" fillOpacity="0.22" />
        <rect x="10.5" y="9.5" width="3" height="11" fill="#FF6B47" />
        <rect x="2.5" y="6.5" width="19" height="4" rx="2" fill="currentColor" />
        <circle cx="9.5" cy="5" r="2" fill="#FF6B47" />
        <circle cx="14.5" cy="5" r="2" fill="#FF6B47" />
    </BaseIcon>
);

export const CoinsIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <ellipse cx="9.5" cy="7.5" rx="6" ry="3" fill="currentColor" />
        <path d="M3.5 7.5V12.5C3.5 14.2 6.2 15.5 9.5 15.5C12.8 15.5 15.5 14.2 15.5 12.5V7.5" fill="currentColor" fillOpacity="0.3" />
        <circle cx="16.5" cy="15.5" r="4.8" fill="#FF6B47" />
        <circle cx="16.5" cy="15.5" r="2" fill="white" fillOpacity="0.35" />
    </BaseIcon>
);

export const BanknoteIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <rect x="2" y="5.5" width="20" height="13" rx="3.5" fill="currentColor" />
        <circle cx="12" cy="12" r="3.4" fill="#FF6B47" />
        <circle cx="6.2" cy="12" r="1.2" fill="white" fillOpacity="0.5" />
        <circle cx="17.8" cy="12" r="1.2" fill="white" fillOpacity="0.5" />
    </BaseIcon>
);

export const TagIcon = (props: IconProps) => (
    <BaseIcon {...props}>
        <path d="M3.5 11.8V5.5C3.5 4.1 4.6 3 6 3H12.3C13 3 13.7 3.3 14.2 3.8L20.2 9.8C21.2 10.8 21.2 12.4 20.2 13.4L13.4 20.2C12.4 21.2 10.8 21.2 9.8 20.2L3.8 14.2C3.3 13.7 3.5 13 3.5 11.8Z" fill="currentColor" />
        <circle cx="8.2" cy="8.2" r="2" fill="#FF6B47" />
    </BaseIcon>
);

// Smart resolver by Indonesian/English category name returned by Laravel
export function CategoryGlyph({ name, className = 'w-4 h-4' }: { name?: string | null; className?: string }) {
    const key = (name ?? '').toLowerCase();
    if (/makan|minum|kopi|kuliner|food|resto/.test(key)) return <FoodIcon className={className} />;
    if (/bensin|bbm|fuel|pertam|spbu/.test(key)) return <FuelIcon className={className} />;
    if (/belanja|shop|grocer|mart|shopee|tokped/.test(key)) return <ShoppingIcon className={className} />;
    if (/hibur|game|nonton|film|fun|kopi/.test(key)) return <GameIcon className={className} />;
    if (/transpor|ojol|gojek|grab|parkir|tol|kereta|bus/.test(key)) return <TransportIcon className={className} />;
    if (/tagih|listrik|air|wifi|internet|bill|cicil|kos|sewa/.test(key)) return <ReceiptIcon className={className} />;
    if (/sehat|obat|dokter|rs|klinik|gym|health/.test(key)) return <HealthIcon className={className} />;
    if (/pendidik|kuliah|buku|kursus|sekolah|edu/.test(key)) return <EduIcon className={className} />;
    if (/gaji|salary|upah|thr/.test(key)) return <SalaryIcon className={className} />;
    if (/hadiah|bonus|kado|gift/.test(key)) return <GiftIcon className={className} />;
    if (/freelance|proyek|project|komisi|usaha|profit/.test(key)) return <CoinsIcon className={className} />;
    if (/tunai|cash|tarik/.test(key)) return <BanknoteIcon className={className} />;
    return <TagIcon className={className} />;
}