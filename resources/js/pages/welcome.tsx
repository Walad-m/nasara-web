import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BrainCircuit,
    CheckCircle2,
    HeartHandshake,
    Shield,
    Sparkles,
    Truck,
} from 'lucide-react';
import { dashboard, login, register } from '@/routes';

type WelcomeProps = {
    canRegister: boolean;
    auth: {
        user: unknown | null;
    };
};

const pillars = [
    {
        title: 'Safety-First Intelligence',
        description:
            'Every recommendation is constrained by safety checks, conflict detection, and auditable decision traces.',
        icon: Shield,
    },
    {
        title: 'Human-Centered Operations',
        description:
            'Providers, riders, and operations teams stay in control with clear queues and manual override controls.',
        icon: HeartHandshake,
    },
    {
        title: 'Resilient AI Infrastructure',
        description:
            'Fallback logic and reliability guardrails keep the system dependable even when external AI services degrade.',
        icon: BrainCircuit,
    },
];

const features = [
    'Privacy-aware intake workflows',
    'AI-assisted triage and safety checks',
    'Role-based operational dashboards',
    'SLA monitoring and rerouting controls',
    'Admin observability and intervention tools',
    'Scalable architecture for health operations',
];

export default function Welcome() {
    const { canRegister, auth } = usePage<WelcomeProps>().props;

    return (
        <>
            <Head title="Nasara | Intelligent Care Operations" />

            <div className="min-h-screen bg-[#FFFFFF] text-slate-900">
                <div className="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_20%_20%,rgba(255,196,113,0.28),transparent_45%),radial-gradient(circle_at_80%_0%,rgba(94,204,255,0.2),transparent_40%),linear-gradient(180deg,#fffdf7,#f6fbff)]" />

                <header className="mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6 lg:px-8">
                    <div className="flex items-center gap-2">
                        <div className="rounded-lg bg-slate-900 px-2 py-1 text-xs font-bold tracking-[0.14em] text-white uppercase">
                            Nasara
                        </div>
                        <span className="hidden text-sm text-slate-600 md:inline">
                            Intelligent Healthcare Operations
                        </span>
                    </div>

                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700"
                            >
                                Dashboard
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-white"
                                >
                                    Log in
                                </Link>
                                {canRegister && (
                                    <Link
                                        href={register()}
                                        className="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cyan-700"
                                    >
                                        Get started
                                    </Link>
                                )}
                            </>
                        )}
                    </nav>
                </header>

                <main className="mx-auto grid w-full max-w-6xl gap-8 px-6 pb-10 lg:grid-cols-[1.2fr_0.8fr] lg:px-8 lg:pb-16">
                    <section className="rounded-3xl border border-slate-200/70 bg-white/85 p-8 shadow-[0_20px_80px_-60px_rgba(16,24,40,0.35)] backdrop-blur">
                        <p className="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                            <Sparkles className="h-3.5 w-3.5" />
                            Built for modern healthcare teams
                        </p>
                        <h1 className="mt-5 text-4xl font-semibold leading-tight text-slate-950 lg:text-6xl">
                            One platform for trusted AI and real-world care coordination.
                        </h1>
                        <p className="mt-5 max-w-2xl text-base leading-relaxed text-slate-600 lg:text-lg">
                            Nasara helps organizations unify clinical decision support and field operations.
                            The result is faster response, clearer ownership, and safer execution from intake to fulfillment.
                        </p>

                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link
                                href={auth.user ? dashboard() : login()}
                                className="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700"
                            >
                                Explore platform
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                            {canRegister && !auth.user && (
                                <Link
                                    href={register()}
                                    className="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-800 transition hover:bg-slate-50"
                                >
                                    Create account
                                </Link>
                            )}
                        </div>
                    </section>

                    <section className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm">
                        <h2 className="text-xl font-semibold text-slate-950">System highlights</h2>
                        <ul className="mt-5 space-y-3">
                            {features.map((feature) => (
                                <li
                                    key={feature}
                                    className="flex items-start gap-3 text-sm text-slate-600"
                                >
                                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-cyan-700" />
                                    <span>{feature}</span>
                                </li>
                            ))}
                        </ul>
                    </section>
                </main>

                <section className="mx-auto grid w-full max-w-6xl gap-4 px-6 pb-12 lg:grid-cols-3 lg:px-8">
                    {pillars.map((pillar) => (
                        <article
                            key={pillar.title}
                            className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <pillar.icon className="h-5 w-5 text-cyan-700" />
                            <h3 className="mt-4 text-lg font-semibold text-slate-900">
                                {pillar.title}
                            </h3>
                            <p className="mt-2 text-sm leading-relaxed text-slate-600">
                                {pillar.description}
                            </p>
                        </article>
                    ))}
                </section>

                <section className="mx-auto w-full max-w-6xl px-6 pb-14 lg:px-8">
                    <div className="rounded-3xl border border-slate-200/80 bg-gradient-to-r from-slate-950 to-cyan-950 p-8 text-white shadow-sm">
                        <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <p className="text-xs font-semibold tracking-[0.16em] text-cyan-200 uppercase">
                                    About Nasara
                                </p>
                                <h3 className="mt-2 text-2xl font-semibold lg:text-3xl">
                                    Purpose-built for organizations managing critical care workflows.
                                </h3>
                                <p className="mt-3 max-w-3xl text-sm text-slate-200 lg:text-base">
                                    Our mission is to combine responsible AI with dependable operations so healthcare organizations can deliver better outcomes without sacrificing safety or accountability.
                                </p>
                            </div>
                            <div className="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm">
                                <Truck className="h-4 w-4 text-cyan-200" />
                                Real-time coordination across care and delivery teams
                            </div>
                        </div>
                    </div>
                </section>

                <footer className="border-t border-slate-200/70 bg-white/70">
                    <div className="mx-auto flex w-full max-w-6xl flex-col gap-2 px-6 py-6 text-sm text-slate-600 md:flex-row md:items-center md:justify-between lg:px-8">
                        <p>Nasara platform</p>
                        <p>Privacy-aware AI for healthcare operations.</p>
                    </div>
                </footer>
            </div>
        </>
    );
}
