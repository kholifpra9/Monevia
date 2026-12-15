import type { ComponentProps } from 'react';

import CreateTransaction from './create';

export default function EditTransaction(props: ComponentProps<typeof CreateTransaction>) {
    return <CreateTransaction {...props} />;
}

EditTransaction.layout = {
    breadcrumbs: [
        {
            title: 'Transaksi',
            href: '/transactions',
        },
        {
            title: 'Edit',
            href: '/transactions',
        },
    ],
};