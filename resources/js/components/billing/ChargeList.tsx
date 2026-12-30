import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';

export type ChargeDisplayState =
    | 'pending'
    | 'paid'
    | 'invoiced'
    | 'dispensed'
    | 'voided';

export type ChargeListItem = {
    id: string;
    description: string;
    quantity: number;
    unit_price: string;
    total_amount: string;
    status: string;
    display_state: ChargeDisplayState;
    voidable: boolean;
};

const stateLabels: Record<ChargeDisplayState, string> = {
    pending: 'Pending payment',
    paid: 'Cash receipt issued',
    invoiced: 'Invoiced',
    dispensed: 'Dispensed',
    voided: 'Voided',
};

const stateClasses: Record<ChargeDisplayState, string> = {
    pending: '',
    paid: 'border-success/30 bg-success/10 text-success',
    invoiced: 'border-warning/30 bg-warning/10 text-warning',
    dispensed:
        'border-blue-300 bg-blue-100 text-blue-800 dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-200',
    voided: '',
};

export function ChargeStateBadge({ state }: { state: ChargeDisplayState }) {
    const variant =
        state === 'pending'
            ? 'secondary'
            : state === 'voided'
              ? 'destructive'
              : 'outline';

    return (
        <Badge variant={variant} className={stateClasses[state]}>
            {stateLabels[state]}
        </Badge>
    );
}

export function ChargeStateLegend() {
    return (
        <div
            aria-label="Bill item colour legend"
            className="flex flex-wrap gap-2 text-xs"
        >
            {(
                [
                    ['pending', 'Black = pending payment'],
                    ['paid', 'Green = cash receipt issued'],
                    ['invoiced', 'Yellow = invoiced (insurance credit)'],
                    ['dispensed', 'Blue = dispensed / given / done'],
                    ['voided', 'Red = voided'],
                ] as const
            ).map(([state, description]) => (
                <span key={state} className="flex items-center gap-1">
                    <ChargeStateBadge state={state} />
                    <span>{description}</span>
                </span>
            ))}
        </div>
    );
}

export function ChargeList({
    items,
    formatAmount,
    renderAction,
}: {
    items: ChargeListItem[];
    formatAmount: (amount: string) => string;
    renderAction?: (item: ChargeListItem) => ReactNode;
}) {
    return (
        <div className="grid gap-3">
            <div className="overflow-x-auto rounded-md border">
                <table className="w-full min-w-[32rem] text-left text-sm">
                    <thead className="bg-muted/50">
                        <tr>
                            <th className="px-3 py-2 font-medium">Item</th>
                            <th className="px-3 py-2 font-medium">Quantity</th>
                            <th className="px-3 py-2 font-medium">
                                Unit price
                            </th>
                            <th className="px-3 py-2 text-right font-medium">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {items.map((item) => (
                            <tr key={item.id} className="border-t">
                                <td className="px-3 py-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span>{item.description}</span>
                                        <ChargeStateBadge
                                            state={item.display_state}
                                        />
                                    </div>
                                    {renderAction?.(item)}
                                </td>
                                <td className="px-3 py-2">{item.quantity}</td>
                                <td className="px-3 py-2">
                                    {formatAmount(item.unit_price)}
                                </td>
                                <td className="px-3 py-2 text-right">
                                    {formatAmount(item.total_amount)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <ChargeStateLegend />
        </div>
    );
}
