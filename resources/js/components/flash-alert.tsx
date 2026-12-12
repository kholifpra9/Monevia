import { usePage } from '@inertiajs/react';

export function FlashAlert() {
    const { flash } = usePage<{ flash?: { warning?: string | null } }>().props;

    if (!flash?.warning) {
        return null;
    }

    return (
        <div role="alert" className="rounded-md border border-amber-500/50 bg-amber-500/10 p-3 text-sm">
            {flash.warning}
        </div>
    );
}