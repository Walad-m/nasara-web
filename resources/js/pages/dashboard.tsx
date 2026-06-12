import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BellRing,
    BrainCircuit,
    CheckCircle2,
    ClipboardList,
    ShieldCheck,
    Settings,
    Truck,
    Users,
} from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { badgeVariants } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import type { Auth } from '@/types/auth';

type DashboardCard = {
    title: string;
    description: string;
    href: string;
    icon: React.ComponentType<{ className?: string }>;
    tone?: 'default' | 'muted';
};

const roleCopy: Record<string, { title: string; description: string; cards: DashboardCard[] }> = {
    patient: {
        title: 'Patient dashboard',
        description:
            'Manage your account, review updates from the care team, and keep your profile ready for the next request.',
        cards: [
            {
                title: 'Share health update',
                description: 'Tell the care team what is happening with your health right now.',
                href: '/health/update',
                icon: ClipboardList,
            },
            {
                title: 'Open notifications',
                description: 'Check messages and approval updates from Nasara.',
                href: '/notifications',
                icon: BellRing,
            },
            {
                title: 'Update profile',
                description: 'Keep your personal details and contact info current.',
                href: '/settings/profile',
                icon: Settings,
            },
            {
                title: 'Security settings',
                description: 'Review password and account security options.',
                href: '/settings/security',
                icon: ShieldCheck,
            },
        ],
    },
    provider: {
        title: 'Provider dashboard',
        description:
            'Handle assignment queues, monitor alerts, and keep patient work moving without leaving the platform.',
        cards: [
            {
                title: 'Provider queue',
                description: 'Review assigned patient work and respond to requests.',
                href: '/provider/queue',
                icon: ClipboardList,
            },
            {
                title: 'Admin alerts',
                description: 'See stalled work and reassignments in progress.',
                href: '/admin/alerts',
                icon: BellRing,
            },
            {
                title: 'Notifications inbox',
                description: 'Read approval and workflow updates.',
                href: '/notifications',
                icon: Settings,
            },
        ],
    },
    rider: {
        title: 'Rider dashboard',
        description:
            'Track delivery work, respond to assignments, and stay informed about route changes.',
        cards: [
            {
                title: 'Rider queue',
                description: 'Review delivery tasks waiting for action.',
                href: '/rider/queue',
                icon: Truck,
            },
            {
                title: 'Notifications inbox',
                description: 'Check the latest updates and approvals.',
                href: '/notifications',
                icon: BellRing,
            },
            {
                title: 'Update profile',
                description: 'Keep your account details current.',
                href: '/settings/profile',
                icon: Settings,
            },
        ],
    },
    admin: {
        title: 'Admin dashboard',
        description:
            'Use the control center to approve stakeholders, watch alerts, and monitor AI health.',
        cards: [
            {
                title: 'Stakeholders',
                description: 'Approve or revoke provider and rider access.',
                href: '/admin/stakeholders',
                icon: Users,
            },
            {
                title: 'Admin alerts',
                description: 'Handle stalled assignments and manual reroutes.',
                href: '/admin/alerts',
                icon: BellRing,
            },
            {
                title: 'AI status',
                description: 'Check runtime mode and circuit breaker state.',
                href: '/admin/ai-status',
                icon: BrainCircuit,
            },
        ],
    },
};

const sharedCards: DashboardCard[] = [
    {
        title: 'Notifications',
        description: 'Review inbox updates from the platform.',
        href: '/notifications',
        icon: BellRing,
    },
    {
        title: 'Profile settings',
        description: 'Update your name, email, and account details.',
        href: '/settings/profile',
        icon: Settings,
    },
    {
        title: 'Security settings',
        description: 'Change your password and account protection options.',
        href: '/settings/security',
        icon: ShieldCheck,
    },
];

export default function Dashboard() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const role = auth.user?.role ?? 'patient';
    const content = roleCopy[role] ?? roleCopy.patient;
    const unreadCount = auth.unreadNotificationsCount ?? 0;
    const cards = [...content.cards, ...sharedCards.filter((card) => !content.cards.some((item) => item.href === card.href))];

    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-8 p-4">
                <section className="overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-white via-slate-50 to-cyan-50 p-6 shadow-sm lg:p-8">
                    <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                        <div className="max-w-2xl space-y-4">
                            <div className="inline-flex rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-slate-600">
                                {role} workspace
                            </div>
                            <h1 className="text-3xl font-semibold tracking-tight text-slate-950 lg:text-5xl">
                                {content.title}
                            </h1>
                            <p className="text-sm leading-relaxed text-slate-600 lg:text-base">
                                {content.description}
                            </p>
                        </div>

                        <div className="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div className="flex items-center justify-between gap-6 text-sm">
                                <span className="text-slate-500">Unread notifications</span>
                                <span className="font-semibold text-slate-900">{unreadCount}</span>
                            </div>
                            <div className="flex items-center justify-between gap-6 text-sm">
                                <span className="text-slate-500">Signed in as</span>
                                <span className="font-semibold capitalize text-slate-900">{role}</span>
                            </div>
                            <Link
                                href="/notifications"
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700"
                            >
                                View inbox
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>
                    </div>
                </section>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {cards.map((card) => {
                        const Icon = card.icon;

                        return (
                            <Link key={card.title} href={card.href} className="group">
                                <Card className="h-full border-slate-200 transition hover:-translate-y-0.5 hover:shadow-md">
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2 text-lg">
                                            <Icon className="h-5 w-5 text-cyan-700" />
                                            {card.title}
                                        </CardTitle>
                                        <CardDescription>{card.description}</CardDescription>
                                    </CardHeader>
                                    <CardContent className="flex items-center justify-between text-sm text-slate-500">
                                        <span>Open page</span>
                                        <ArrowRight className="h-4 w-4 transition group-hover:translate-x-1" />
                                    </CardContent>
                                </Card>
                            </Link>
                        );
                    })}
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <Card className="border-slate-200 bg-white">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                                What you can do now
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm text-slate-600">
                            {role === 'patient' && <p>Share a health update, check inbox updates, and keep your profile up to date.</p>}
                            {role === 'provider' && <p>Review provider assignments and respond quickly to patient work.</p>}
                            {role === 'rider' && <p>Review rider assignments and handle delivery tasks without delay.</p>}
                            {role === 'admin' && <p>Approve stakeholders, handle alerts, and keep the AI runtime healthy.</p>}
                        </CardContent>
                    </Card>

                    <Card className="border-slate-200 bg-white">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Users className="h-5 w-5 text-cyan-700" />
                                Nasara overview
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm text-slate-600">
                            <p>Privacy-aware intake, AI triage, and human oversight work together in one platform.</p>
                            <p>Operations remain auditable, role-based, and controlled by the right people.</p>
                        </CardContent>
                    </Card>

                    <Card className="border-slate-200 bg-white">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ClipboardList className="h-5 w-5 text-slate-700" />
                                Quick links
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-2 text-sm">
                            <Link href="/notifications" className="text-cyan-700 hover:underline">Notifications</Link>
                            <Link href="/settings/profile" className="text-cyan-700 hover:underline">Profile</Link>
                            <Link href="/settings/security" className="text-cyan-700 hover:underline">Security</Link>
                        </CardContent>
                    </Card>
                </section>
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
