import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/finance';

export function Pager({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex items-center justify-between pt-2">
            {page.prev_page_url ? (
                <Button variant="outline" asChild>
                    <Link href={page.prev_page_url}>Sebelumnya</Link>
                </Button>
            ) : (
                <Button variant="outline" disabled>
                    Sebelumnya
                </Button>
            )}
            <span className="text-sm text-muted-foreground">
                {page.current_page} / {page.last_page}
            </span>
            {page.next_page_url ? (
                <Button variant="outline" asChild>
                    <Link href={page.next_page_url}>Berikutnya</Link>
                </Button>
            ) : (
                <Button variant="outline" disabled>
                    Berikutnya
                </Button>
            )}
        </div>
    );
}