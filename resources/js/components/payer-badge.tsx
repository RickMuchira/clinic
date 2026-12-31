import { Badge } from '@/components/ui/badge';

/** A visit with no payer is treated as cash, as the payment gates do. */
export type Payer = { name: string; type: string } | null;

export const isInsured = (payer: Payer) => payer?.type === 'sponsor';

export function PayerBadge({ payer, hint }: { payer: Payer; hint?: string }) {
    return (
        <span className="flex flex-wrap items-center gap-2">
            <Badge variant={isInsured(payer) ? 'default' : 'secondary'}>
                {isInsured(payer) ? `Insurance · ${payer?.name}` : 'Cash'}
            </Badge>
            {hint && <span className="text-xs font-normal">{hint}</span>}
        </span>
    );
}
