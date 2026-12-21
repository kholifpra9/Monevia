import type { CSSProperties } from 'react';

interface LogoProps {
    mode?: 'light' | 'dark' | 'auto';
    size?: 'sm' | 'md' | 'lg' | 'xl';
    className?: string;
}

const SIZE_MAP: Record<NonNullable<LogoProps['size']>, { text: string; dot: CSSProperties }> = {
    sm: { text: 'text-[22px]', dot: { width: 6.5, height: 6.5, top: 4, right: 16 } },
    md: { text: 'text-[26px]', dot: { width: 7.5, height: 7.5, top: 5, right: 19 } },
    lg: { text: 'text-[38px]', dot: { width: 10, height: 10, top: 8, right: 27 } },
    xl: { text: 'text-[46px]', dot: { width: 12, height: 12, top: 10, right: 33 } },
};

export function MoneviaLogo({ mode = 'auto', size = 'md', className = '' }: LogoProps) {
    const s = SIZE_MAP[size];
    const colorClass =
        mode === 'dark'
            ? 'text-[#F4F7FB]'
            : mode === 'light'
              ? 'text-mv-navy'
              : 'text-mv-navy dark:text-[#F4F7FB]';

    return (
        <span
            className={`relative inline-flex select-none items-baseline font-logo leading-none tracking-normal ${s.text} ${className}`}
            aria-label="Monevia"
        >
            <span className={colorClass}>Monevıa</span>
            <span
                aria-hidden="true"
                className="pointer-events-none absolute left-0 top-0 text-mv-coral"
                style={{ clipPath: 'polygon(0 0, 34% 0, 26% 100%, 0 100%)' }}
            >
                Monevıa
            </span>
            <span
                aria-hidden="true"
                className="pointer-events-none absolute rounded-full bg-mv-coral"
                style={s.dot}
            />
        </span>
    );
}

export function MoneviaIcon({ mode = 'auto', className = 'size-9' }: { mode?: 'light' | 'dark' | 'auto'; className?: string }) {
    const isDark = mode === 'dark';
    const isLight = mode === 'light';

    return (
        <svg viewBox="0 0 44 44" fill="none" className={`shrink-0 ${className}`} aria-label="Monevia Icon">
            <rect
                x="1"
                y="1"
                width="42"
                height="42"
                rx="13"
                className={
                    isDark
                        ? 'fill-[#10243D] stroke-white/15'
                        : isLight
                          ? 'fill-mv-navy stroke-mv-navy/10'
                          : 'fill-mv-navy stroke-mv-navy/10 dark:fill-[#10243D] dark:stroke-white/15'
                }
                strokeWidth="1.5"
            />
            <path
                d="M10.5 29V18.5C10.5 15.2 13.5 14 15.8 16L18.8 18.8"
                stroke="#FF6B47"
                strokeWidth="3.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="M18.8 18.8L22 21.8L27.5 16.5C29.4 14.7 32.5 16 32.5 18.8V29"
                stroke="#F6F7FA"
                strokeWidth="3.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <circle cx="32.5" cy="11.5" r="3" fill="#FF6B47" />
        </svg>
    );
}

export default function AppLogo() {
    return <MoneviaLogo mode="auto" size="md" />;
}