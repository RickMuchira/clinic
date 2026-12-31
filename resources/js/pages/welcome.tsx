import { Head, Link, usePage } from '@inertiajs/react';
import { Moon, Sun } from 'lucide-react';
import { useAppearance } from '@/hooks/use-appearance';
import { dashboard, login } from '@/routes';
import type { Auth } from '@/types/auth';

type WelcomePageProps = {
    auth: Auth;
    name: string;
};

const flow = ['Reception', 'Triage', 'Consultation', 'Laboratory', 'Billing', 'Pharmacy'];

const features = [
    ['A queue everyone can follow', 'Register patients, flag emergencies and send each visit to the right room.'],
    ['The visit on one record', 'Vitals, notes, diagnoses, lab results and prescriptions stay with the patient.'],
    ['Money and stock accounted for', 'Invoices, receipts and shift cash counts, with expiry and reorder alerts in the pharmacy.'],
];

const glossy =
    'inline-flex min-h-11 items-center justify-center rounded-lg bg-primary bg-linear-to-b from-white/15 to-black/10 px-6 font-semibold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_8px_20px_rgb(30_77_64/0.25)] hover:brightness-110 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none';

export default function Welcome() {
    const { auth, name } = usePage<WelcomePageProps>().props;
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const dark = resolvedAppearance === 'dark';
    const href = auth.user ? dashboard() : login();
    const action = auth.user ? 'Open dashboard' : 'Log in';

    return (
        <>
            <Head title="Welcome" />
            <div className="min-h-screen bg-background text-foreground">
                <div className="mx-auto max-w-6xl px-6 py-5">
                    <header className="flex items-center justify-between">
                        <span className="text-lg font-semibold">{name}</span>
                        <button
                            type="button"
                            onClick={() => updateAppearance(dark ? 'light' : 'dark')}
                            aria-label={dark ? 'Use light mode' : 'Use dark mode'}
                            className="grid size-11 place-items-center rounded-lg border bg-card focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            {dark ? <Sun className="size-5" /> : <Moon className="size-5" />}
                        </button>
                    </header>

                    <main>
                        <section className="grid items-center gap-12 py-16 lg:grid-cols-[1.2fr_1fr] lg:py-24">
                            <div>
                                <h1 className="text-4xl leading-tight font-bold tracking-tight sm:text-6xl">
                                    Every patient, from the front desk
                                    <span className="block text-primary">to the pharmacy.</span>
                                </h1>
                                <p className="mt-6 mb-8 max-w-prose text-lg text-muted-foreground">
                                    One system for your clinic team to register, treat, bill and dispense, with each step handed to the next.
                                </p>
                                <Link href={href} className={glossy}>
                                    {action}
                                </Link>
                            </div>
                            <ol
                                aria-label="Patient journey"
                                className="rounded-2xl border bg-card bg-linear-to-br from-white/40 to-transparent p-6 shadow-2xl shadow-primary/10 dark:from-white/5"
                            >
                                {flow.map((step, i) => (
                                    <li key={step} className="flex items-center gap-4 border-b py-3 last:border-0">
                                        <span className="grid size-8 place-items-center rounded-full bg-accent text-sm font-semibold text-accent-foreground">
                                            {i + 1}
                                        </span>
                                        <span className="font-medium">{step}</span>
                                    </li>
                                ))}
                            </ol>
                        </section>

                        <section className="grid gap-8 border-t py-12 md:grid-cols-3">
                            {features.map(([title, text]) => (
                                <div key={title}>
                                    <h2 className="mb-2 text-lg font-semibold">{title}</h2>
                                    <p className="text-muted-foreground">{text}</p>
                                </div>
                            ))}
                        </section>
                    </main>
                </div>
            </div>
        </>
    );
}
