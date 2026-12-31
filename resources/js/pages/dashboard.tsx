import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    ChevronRight,
    ClipboardList,
    ListOrdered,
    Package,
    Receipt,
    Stethoscope,
    UserPlus,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { dashboard } from '@/routes';
import type { Auth } from '@/types/auth';

type DashboardCard = {
    key: string;
    label: string;
    count: number | null;
    href: string;
};

type DashboardProps = {
    cards: DashboardCard[];
};

type DashboardPageProps = {
    auth: Auth;
};

// Sections arrive from the server in patient-flow order.
const sections: Record<
    string,
    { icon: LucideIcon; hint: string; counted?: string }
> = {
    reception: { icon: UserPlus, hint: 'Register and check in patients' },
    queue: {
        icon: ListOrdered,
        hint: 'See who is waiting',
        counted: 'waiting',
    },
    triage: {
        icon: Activity,
        hint: 'Record vitals',
        counted: 'in your room',
    },
    consultations: {
        icon: Stethoscope,
        hint: 'See your patients',
        counted: 'ready for you',
    },
    laboratory: {
        icon: ClipboardList,
        hint: 'Samples and results',
        counted: 'open tests',
    },
    billing: {
        icon: Receipt,
        hint: 'Invoices and payments',
        counted: 'to invoice',
    },
    pharmacy: { icon: Package, hint: 'Dispense and manage stock' },
    users: { icon: Users, hint: 'Staff accounts' },
};

export default function Dashboard({ cards }: DashboardProps) {
    const { auth } = usePage<DashboardPageProps>().props;
    const stages = cards.filter((card) => card.key !== 'users');
    const admin = cards.filter((card) => card.key === 'users');
    const busy = stages.filter((card) => (card.count ?? 0) > 0);

    return (
        <>
            <Head title="Dashboard" />

            <div className="max-w-6xl space-y-8">
                <section className="rounded-2xl border border-sidebar-border bg-sidebar bg-linear-to-br from-white/10 to-transparent p-6 text-sidebar-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_16px_32px_rgb(18_48_42/0.2)] sm:p-8">
                    <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                        Welcome, {auth.user?.name}
                    </h1>
                    {busy.length > 0 ? (
                        <ul className="mt-5 flex flex-wrap gap-3">
                            {busy.map((card) => (
                                <li key={card.key}>
                                    <Link
                                        href={card.href}
                                        className="flex min-h-11 items-center gap-3 rounded-lg border border-sidebar-border bg-sidebar-accent px-4 py-2 outline-none hover:brightness-110 focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                                    >
                                        <span className="text-3xl font-semibold text-sidebar-primary tabular-nums">
                                            {card.count}
                                        </span>
                                        <span className="text-sm">
                                            {card.label}: {sections[card.key]?.counted}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="mt-2">No counted work is waiting right now.</p>
                    )}
                </section>

                {cards.length === 0 && (
                    <p className="text-muted-foreground">
                        Your account has no work areas. Ask an administrator.
                    </p>
                )}

                {stages.length > 0 && (
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">Patient flow</h2>
                        <ol className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            {stages.map((card) => {
                                const section = sections[card.key];
                                const Icon = section?.icon ?? ChevronRight;

                                return (
                                    <li key={card.key}>
                                        <Link
                                            href={card.href}
                                            prefetch
                                            className="flex h-full min-h-36 flex-col justify-between gap-4 rounded-xl border bg-card p-5 outline-none hover:border-primary focus-visible:ring-2 focus-visible:ring-ring"
                                        >
                                            <span className="flex items-center gap-3 font-semibold">
                                                <span className="grid size-10 place-items-center rounded-lg bg-accent text-accent-foreground">
                                                    <Icon className="size-5" aria-hidden="true" />
                                                </span>
                                                {card.label}
                                            </span>
                                            {card.count !== null && (
                                                <span className="flex items-baseline gap-2">
                                                    <span className="text-4xl font-semibold tabular-nums">{card.count}</span>
                                                    <span className="text-sm text-muted-foreground">{section?.counted}</span>
                                                </span>
                                            )}
                                            <span className="text-sm text-muted-foreground">{section?.hint}</span>
                                        </Link>
                                    </li>
                                );
                            })}
                        </ol>
                    </section>
                )}

                {admin.map((card) => (
                    <Link
                        key={card.key}
                        href={card.href}
                        className="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        <Users className="size-4" aria-hidden="true" />
                        Manage staff accounts
                    </Link>
                ))}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
