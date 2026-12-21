import { createContext, useCallback, useContext, useEffect, useState, type PropsWithChildren } from 'react';

const PRIVACY_KEY = 'monevia_privacy_masked';

interface PrivacyContextValue {
    masked: boolean;
    toggleMasked: () => void;
}

const PrivacyContext = createContext<PrivacyContextValue>({
    masked: false,
    toggleMasked: () => {},
});

export function PrivacyProvider({ children }: PropsWithChildren) {
    const [masked, setMasked] = useState(false);

    useEffect(() => {
        try {
            if (localStorage.getItem(PRIVACY_KEY) === '1') {
                setMasked(true);
            }
        } catch {
            // ignore storage errors
        }
    }, []);

    const toggleMasked = useCallback(() => {
        setMasked((prev) => {
            const next = !prev;
            try {
                localStorage.setItem(PRIVACY_KEY, next ? '1' : '0');
            } catch {
                // ignore storage errors
            }
            return next;
        });
    }, []);

    return (
        <PrivacyContext.Provider value={{ masked, toggleMasked }}>
            {children}
        </PrivacyContext.Provider>
    );
}

export function usePrivacy() {
    return useContext(PrivacyContext);
}

export function formatIDR(val: number | string | null | undefined, masked = false): string {
    if (masked) return 'Rp •••••••';
    const n = Math.trunc(Number(val) || 0);
    const neg = n < 0;
    return `${neg ? '-' : ''}Rp${Math.abs(n).toLocaleString('id-ID')}`;
}

export function formatShortDateID(iso: string | null | undefined): string {
    if (!iso) return '-';
    const safe = iso.length === 10 ? `${iso}T00:00:00` : iso;
    const d = new Date(safe);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}