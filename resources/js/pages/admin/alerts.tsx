import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import type { AdminAlertsPageProps } from '@/types/admin';

function AlertList({
    title,
    items,
    type,
}: {
    title: string;
    items: AdminAlertsPageProps['providerStalled'];
    type: 'provider' | 'rider';
}) {
    const [pendingId, setPendingId] = useState<number | null>(null);

    const runReassign = (id: number) => {
        const isProvider = type === 'provider';

        setPendingId(id);

        router.patch(
            isProvider
                ? `/admin/alerts/provider/${id}/reassign`
                : `/admin/alerts/rider/${id}/reassign`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        isProvider
                            ? 'Provider reassignment triggered.'
                            : 'Rider reassignment triggered.',
                    );
                },
                onError: () => {
                    toast.error('Unable to trigger reassignment. Please try again.');
                },
                onFinish: () => {
                    setPendingId(null);
                },
            },
        );
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {items.length === 0 ? (
                    <div className="text-sm text-muted-foreground">No stalled assignments.</div>
                ) : (
                    items.map((item) => (
                        <div key={item.id} className="flex items-center justify-between rounded-md border p-3 text-sm">
                            <div className="space-y-1">
                                <div className="font-medium">{item.orderId ?? `Order ${item.id}`}</div>
                                <div className="text-muted-foreground">
                                    Due: {item.dueAt ? new Date(item.dueAt).toLocaleString() : 'Not set'}
                                </div>
                            </div>
                            <div className="flex items-center gap-2">
                                <Badge variant="destructive">{item.status}</Badge>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={pendingId !== null}
                                    onClick={() => runReassign(item.id)}
                                >
                                    {pendingId === item.id && <Spinner className="mr-2" />}
                                    {pendingId === item.id ? 'Reassigning...' : 'Reassign now'}
                                </Button>
                            </div>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

export default function AdminAlerts({ totals, providerStalled, riderStalled, pendingStakeholders }: AdminAlertsPageProps) {
    const [pendingStakeholderId, setPendingStakeholderId] = useState<number | null>(null);

    return (
        <>
            <Head title="Admin Alerts" />

            <div className="space-y-6 p-4">
                <Heading title="Admin alerts" description="Monitor stalled provider and rider assignments." />

                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Provider stalled</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-3xl font-semibold">{totals.provider}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Rider stalled</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-3xl font-semibold">{totals.rider}</div>
                        </CardContent>
                    </Card>
                    <Card className="md:col-span-2">
                        <CardHeader>
                            <CardTitle>Pending stakeholders</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-3xl font-semibold">{totals.pendingStakeholders}</div>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <AlertList title="Provider assignment alerts" items={providerStalled} type="provider" />
                    <AlertList title="Rider assignment alerts" items={riderStalled} type="rider" />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Stakeholder approvals</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {pendingStakeholders.length === 0 ? (
                            <div className="text-sm text-muted-foreground">No pending stakeholders.</div>
                        ) : (
                            pendingStakeholders.map((stakeholder) => (
                                <div key={stakeholder.id} className="flex items-center justify-between rounded-md border p-3 text-sm">
                                    <div className="space-y-1">
                                        <div className="font-medium">{stakeholder.name}</div>
                                        <div className="text-muted-foreground">{stakeholder.email}</div>
                                        <div className="text-muted-foreground">
                                            {stakeholder.role} • Created{' '}
                                            {stakeholder.createdAt
                                                ? new Date(stakeholder.createdAt).toLocaleString()
                                                : 'unknown'}
                                        </div>
                                    </div>
                                    <Button
                                        size="sm"
                                        disabled={pendingStakeholderId !== null}
                                        onClick={() => {
                                            setPendingStakeholderId(stakeholder.id);

                                            router.patch(
                                                `/admin/alerts/stakeholders/${stakeholder.id}/approve`,
                                                {},
                                                {
                                                    preserveScroll: true,
                                                    onSuccess: () => {
                                                        toast.success('Stakeholder approved successfully.');
                                                    },
                                                    onError: () => {
                                                        toast.error('Unable to approve stakeholder. Please try again.');
                                                    },
                                                    onFinish: () => {
                                                        setPendingStakeholderId(null);
                                                    },
                                                },
                                            );
                                        }}
                                    >
                                        {pendingStakeholderId === stakeholder.id && <Spinner className="mr-2" />}
                                        {pendingStakeholderId === stakeholder.id
                                            ? 'Approving...'
                                            : 'Approve stakeholder'}
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminAlerts.layout = {
    breadcrumbs: [
        {
            title: 'Admin alerts',
            href: '/admin/alerts',
        },
    ],
};
