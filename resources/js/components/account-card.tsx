import { useId } from 'react';
import { Star, Wifi } from 'lucide-react';
import { BanknoteIcon, EyeIcon, EyeOffIcon, WalletIcon } from '@/components/monevia-icons';
import { formatIDR } from '@/components/monevia-privacy';
import { ACCOUNT_TYPE_LABELS, type AccountSummary } from '@/types/finance';

export type CardSkinId =
    | 'monevia-navy'
    | 'coral-pop'
    | 'frost-pearl'
    | 'ocean-royal'
    | 'mint-savings'
    | 'obsidian-slate'
    | 'berry-mist'
    | 'cash-gold';

interface SkinConfig {
    id: CardSkinId;
    label: string;
    bg: string;
    swatch: string;
    text: string;
    sub: string;
    pattern: 'coral-arc' | 'rings' | 'waves-dark' | 'dots' | 'waves' | 'prism' | 'stripe' | 'sleeve';
    chipTone: 'gold' | 'silver';
}

export const CARD_SKINS: Record<CardSkinId, SkinConfig> = {
    'monevia-navy': {
        id: 'monevia-navy',
        label: 'Monevia Navy',
        bg: 'bg-linear-to-br from-mv-navy via-mv-navy-hover to-[#1E4D7F]',
        swatch: 'from-mv-navy to-[#1E4D7F]',
        text: 'text-white',
        sub: 'text-sky-100/80',
        pattern: 'coral-arc',
        chipTone: 'gold',
    },
    'coral-pop': {
        id: 'coral-pop',
        label: 'Coral Pop',
        bg: 'bg-linear-to-br from-mv-coral via-[#FF7C5C] to-[#FF9B7A]',
        swatch: 'from-mv-coral to-[#FF8F70]',
        text: 'text-white',
        sub: 'text-orange-50/90',
        pattern: 'rings',
        chipTone: 'silver',
    },
    'frost-pearl': {
        id: 'frost-pearl',
        label: 'Frost Pearl',
        bg: 'bg-linear-to-br from-white via-[#F4F7FC] to-[#E6EEF8]',
        swatch: 'from-white to-[#DCE6F5]',
        text: 'text-mv-navy',
        sub: 'text-mv-navy/65',
        pattern: 'waves-dark',
        chipTone: 'gold',
    },
    'ocean-royal': {
        id: 'ocean-royal',
        label: 'Ocean Royal',
        bg: 'bg-linear-to-br from-[#0B4F9C] via-[#1266C2] to-[#1B7AD6]',
        swatch: 'from-[#0B4F9C] to-[#1B7AD6]',
        text: 'text-white',
        sub: 'text-sky-100/85',
        pattern: 'dots',
        chipTone: 'silver',
    },
    'mint-savings': {
        id: 'mint-savings',
        label: 'Mint Savings',
        bg: 'bg-linear-to-br from-mv-teal via-[#0D9488] to-[#14B8A6]',
        swatch: 'from-mv-teal to-[#14B8A6]',
        text: 'text-white',
        sub: 'text-teal-50/85',
        pattern: 'waves',
        chipTone: 'gold',
    },
    'obsidian-slate': {
        id: 'obsidian-slate',
        label: 'Obsidian Slate',
        bg: 'bg-linear-to-br from-[#0B1220] via-[#162235] to-[#24344D]',
        swatch: 'from-[#0B1220] to-[#24344D]',
        text: 'text-white',
        sub: 'text-slate-300',
        pattern: 'prism',
        chipTone: 'silver',
    },
    'berry-mist': {
        id: 'berry-mist',
        label: 'Berry Mist',
        bg: 'bg-linear-to-br from-[#4C1D95] via-[#6D28D9] to-[#7C3AED]',
        swatch: 'from-[#4C1D95] to-[#7C3AED]',
        text: 'text-white',
        sub: 'text-violet-100/85',
        pattern: 'stripe',
        chipTone: 'silver',
    },
    'cash-gold': {
        id: 'cash-gold',
        label: 'Cash Gold',
        bg: 'bg-linear-to-br from-[#9A6700] via-[#B87D14] to-[#D99B26]',
        swatch: 'from-[#9A6700] to-[#D99B26]',
        text: 'text-white',
        sub: 'text-amber-50/90',
        pattern: 'sleeve',
        chipTone: 'gold',
    },
};

const FALLBACK_SKINS: CardSkinId[] = [
    'ocean-royal',
    'mint-savings',
    'coral-pop',
    'obsidian-slate',
    'berry-mist',
    'frost-pearl',
];

export function resolveAccountSkin(
    account: Pick<AccountSummary, 'id' | 'name' | 'account_type' | 'provider_name' | 'is_primary'>,
): CardSkinId {
    if (account.account_type === 'cash') return 'cash-gold';
    if (account.is_primary) return 'monevia-navy';

    const label = `${account.name} ${account.provider_name ?? ''}`.toLowerCase();
    if (/seabank|jago|line/.test(label)) return 'mint-savings';
    if (/shopee|spay/.test(label)) return 'coral-pop';
    if (/gopay|dana|bca|mandiri|bri|bni|blu/.test(label)) return 'ocean-royal';
    if (/ovo|jenius|bibit/.test(label)) return 'berry-mist';
    if (/cimb|permata|bsi|ocbc/.test(label)) return 'obsidian-slate';

    let hash = 0;
    const seed = account.id || account.name;
    for (let i = 0; i < seed.length; i += 1) {
        hash = (hash * 31 + seed.charCodeAt(i)) >>> 0;
    }
    return FALLBACK_SKINS[hash % FALLBACK_SKINS.length];
}

function EmvChip({ tone = 'gold' }: { tone?: 'gold' | 'silver' }) {
    const rawId = useId();
    const gradId = `mv-chip-${rawId.replace(/[^a-zA-Z0-9]/g, '')}`;

    return (
        <svg viewBox="0 0 38 28" className="h-6 w-8 shrink-0 drop-shadow-sm">
            <defs>
                <linearGradient id={gradId} x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stopColor={tone === 'gold' ? '#FDE68A' : '#F8FAFC'} />
                    <stop offset="50%" stopColor={tone === 'gold' ? '#D97706' : '#CBD5E1'} />
                    <stop offset="100%" stopColor={tone === 'gold' ? '#F59E0B' : '#94A3B8'} />
                </linearGradient>
            </defs>
            <rect x="1" y="1" width="36" height="26" rx="5" fill={`url(#${gradId})`} stroke="rgba(255,255,255,0.55)" strokeWidth="1" />
            <path d="M12 1V27M26 1V27M1 10H12M26 10H37M1 18H12M26 18H37M12 14H26" stroke="rgba(18,48,82,0.28)" strokeWidth="1" />
        </svg>
    );
}

function CardPattern({ type }: { type: SkinConfig['pattern'] }) {
    if (type === 'coral-arc') {
        return (
            <svg className="pointer-events-none absolute inset-0 size-full" viewBox="0 0 320 200" preserveAspectRatio="none">
                <path d="M190 -30 Q 255 95 340 45" stroke="#FF6B47" strokeWidth="18" strokeOpacity="0.32" fill="none" strokeLinecap="round" />
                <circle cx="288" cy="36" r="9" fill="#FF6B47" fillOpacity="0.55" />
                <path d="M-20 155 C 80 105, 190 220, 340 130 L 340 220 L -20 220 Z" fill="white" fillOpacity="0.06" />
            </svg>
        );
    }
    if (type === 'waves-dark') {
        return (
            <svg className="pointer-events-none absolute inset-0 size-full opacity-15" viewBox="0 0 320 200" preserveAspectRatio="none">
                <path d="M-20 140 C 80 80, 180 210, 340 110 L 340 220 L -20 220 Z" fill="#123052" />
                <circle cx="280" cy="40" r="24" fill="#FF6B47" fillOpacity="0.45" />
            </svg>
        );
    }
    if (type === 'waves') {
        return (
            <svg className="pointer-events-none absolute inset-0 size-full opacity-20" viewBox="0 0 320 200" preserveAspectRatio="none">
                <path d="M-20 140 C 80 80, 180 210, 340 110 L 340 220 L -20 220 Z" fill="white" />
            </svg>
        );
    }
    if (type === 'rings') {
        return (
            <svg className="pointer-events-none absolute inset-0 size-full opacity-22" viewBox="0 0 320 200">
                <circle cx="270" cy="45" r="70" stroke="white" strokeWidth="14" fill="none" />
                <circle cx="270" cy="45" r="40" stroke="white" strokeWidth="6" fill="none" />
            </svg>
        );
    }
    if (type === 'dots') {
        return (
            <div
                className="pointer-events-none absolute inset-0 opacity-20"
                style={{ backgroundImage: 'radial-gradient(rgba(255,255,255,0.9) 1.4px, transparent 1.4px)', backgroundSize: '14px 14px' }}
            />
        );
    }
    if (type === 'stripe') {
        return (
            <div
                className="pointer-events-none absolute inset-0 opacity-15"
                style={{
                    backgroundImage:
                        'linear-gradient(135deg, rgba(255,255,255,0.5) 25%, transparent 25%, transparent 50%, rgba(255,255,255,0.5) 50%, rgba(255,255,255,0.5) 75%, transparent 75%, transparent)',
                    backgroundSize: '26px 26px',
                }}
            />
        );
    }
    if (type === 'prism') {
        return (
            <svg className="pointer-events-none absolute inset-0 size-full opacity-25" viewBox="0 0 320 200">
                <polygon points="180,0 320,0 320,160" fill="#3B82F6" />
                <polygon points="240,200 320,90 320,200" fill="#FF6B47" fillOpacity="0.45" />
            </svg>
        );
    }
    return (
        <svg className="pointer-events-none absolute inset-0 size-full opacity-20" viewBox="0 0 320 200">
            <rect x="205" y="-40" width="150" height="280" rx="40" transform="rotate(18 260 100)" fill="#FEF08A" fillOpacity="0.4" />
        </svg>
    );
}

interface AccountCardProps {
    account: AccountSummary;
    masked?: boolean;
    compact?: boolean;
    skinOverride?: CardSkinId;
    suffix?: string | null;
    onToggleMask?: () => void;
    className?: string;
}

export function AccountCard({
    account,
    masked = false,
    compact = false,
    skinOverride,
    suffix,
    onToggleMask,
    className = '',
}: AccountCardProps) {
    const skin = CARD_SKINS[skinOverride ?? resolveAccountSkin(account)];
    const isBank = account.account_type === 'bank';
    const isEwallet = account.account_type === 'e_wallet';
    const typeLabel = ACCOUNT_TYPE_LABELS[account.account_type];
    const isFrost = skin.id === 'frost-pearl';

    return (
        <div
            className={`card-shine relative flex select-none flex-col justify-between overflow-hidden rounded-[22px] border border-white/25 shadow-[0_14px_32px_-10px_rgba(18,48,82,0.28)] transition-all duration-200 hover:-translate-y-1 hover:shadow-[0_20px_38px_-10px_rgba(18,48,82,0.36)] active:scale-[0.985] ${skin.bg} ${skin.text} ${compact ? 'h-39 p-4' : 'h-46.5 p-5'} ${className}`}
        >
            <CardPattern type={skin.pattern} />

            <div className="relative z-10 flex items-start justify-between gap-2">
                <div className="min-w-0">
                    <div className="flex items-center gap-1.5">
                        <span className="truncate text-[15px] font-bold tracking-tight">{account.name}</span>
                        {account.is_primary && (
                            <span className="flex shrink-0 items-center gap-0.5 rounded-full bg-mv-coral px-2 py-0.5 text-[9.5px] font-bold text-white shadow-sm">
                                <Star className="size-2.5 fill-white" /> Primary
                            </span>
                        )}
                    </div>
                    <div className={`truncate text-[10.5px] font-medium ${skin.sub}`}>
                        {account.provider_name || typeLabel}
                    </div>
                </div>
                {isEwallet ? (
                    <Wifi className="size-4 shrink-0 rotate-90 opacity-80" />
                ) : (
                    <span
                        className={`shrink-0 rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wider uppercase ${
                            isFrost ? 'bg-mv-navy/10 text-mv-navy' : 'bg-white/20 text-white'
                        }`}
                    >
                        {typeLabel}
                    </span>
                )}
            </div>

            <div className="relative z-10 flex items-center justify-between gap-2">
                {isBank ? (
                    <EmvChip tone={skin.chipTone} />
                ) : isEwallet ? (
                    <div className={`flex h-6 w-8 items-center justify-center rounded-lg border border-white/25 ${isFrost ? 'bg-mv-navy/10' : 'bg-white/20'}`}>
                        <WalletIcon className="size-3.5" />
                    </div>
                ) : (
                    <div className={`flex h-6 w-8 items-center justify-center rounded-lg border border-white/25 ${isFrost ? 'bg-mv-navy/10' : 'bg-white/20'}`}>
                        <BanknoteIcon className="size-4" />
                    </div>
                )}
                {suffix && (
                    <span className="font-mono-code truncate text-[11px] tracking-widest opacity-85">
                        {suffix}
                    </span>
                )}
            </div>

            <div className="relative z-10 flex items-end justify-between gap-2">
                <div className="min-w-0">
                    <div className={`text-[10px] font-medium ${skin.sub}`}>Saldo</div>
                    <div className={`font-num truncate font-extrabold leading-tight tracking-tight ${compact ? 'text-[17px]' : 'text-[21px]'}`}>
                        {formatIDR(account.balance, masked)}
                    </div>
                </div>
                {onToggleMask && (
                    <button
                        type="button"
                        onClick={(e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            onToggleMask();
                        }}
                        className="cursor-pointer rounded-lg bg-black/15 p-1.5 transition hover:bg-black/25"
                        aria-label={masked ? 'Tampilkan saldo' : 'Sembunyikan saldo'}
                    >
                        {masked ? <EyeOffIcon className="size-3.5" /> : <EyeIcon className="size-3.5" />}
                    </button>
                )}
            </div>
        </div>
    );
}

export function AccountBadge({ name, account }: { name?: string | null; account?: AccountSummary | null }) {
    if (!name && !account) return null;
    const label = account?.name ?? name ?? '-';
    const skin = CARD_SKINS[account ? resolveAccountSkin(account) : 'monevia-navy'];
    const isLight = skin.id === 'frost-pearl';

    return (
        <span
            className={`inline-flex items-center rounded-md bg-linear-to-r px-1.5 py-0.5 text-[9.5px] font-bold ${skin.swatch} ${
                isLight ? 'text-mv-navy' : 'text-white'
            }`}
        >
            {label}
        </span>
    );
}