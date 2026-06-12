import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { AdminStakeholdersPageProps } from '@/types/admin';

export default function StakeholdersPage({
    filters,
    totals,
    stakeholders,
}: AdminStakeholdersPageProps) {
    const [query, setQuery] = useState(filters.q);
    const [pendingActionId, setPendingActionId] = useState<number | null>(null);

    const applyFilters = (next: Partial<AdminStakeholdersPageProps['filters']> = {}) => {
        router.get(
            '/admin/stakeholders',
            {
                status: next.status ?? filters.status,
                role: next.role ?? filters.role,
                q: next.q ?? query,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const runAction = (id: number, action: 'approve' | 'revoke') => {
        setPendingActionId(id);

        router.patch(
            action === 'approve'
                ? `/admin/stakeholders/${id}/approve`
                : `/admin/stakeholders/${id}/revoke`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        action === 'approve'
                            ? 'Stakeholder approved.'
                            : 'Stakeholder approval revoked.',
                    );
                },
                onError: () => {
                    toast.error('Action failed. Please try again.');
                },
                onFinish: () => {
                    setPendingActionId(null);
                },
            },
        );
    };

    return (
        <>
            <Head title="Stakeholders" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Stakeholders"
                    description="Manage provider and rider approvals from one place."
                />

                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Pending</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-3xl font-semibold">{totals.pending}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Approved</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-3xl font-semibold">{totals.approved}</div>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filters</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap gap-2">
                            <Button
                                size="sm"
                                variant={filters.status === 'pending' ? 'default' : 'outline'}
                                onClick={() => applyFilters({ status: 'pending' })}
                            >
                                Pending
                            </Button>
                            <Button
                                size="sm"
                                variant={filters.status === 'approved' ? 'default' : 'outline'}
                                onClick={() => applyFilters({ status: 'approved' })}
                            >
                                Approved
                            </Button>
                        </div>

                        <div className="flex flex-col gap-3 md:flex-row">
                            <Input
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Search name or email"
                                className="md:max-w-sm"
                            />
                            <select
                                value={filters.role}
                                onChange={(event) =>
                                    applyFilters({ role: event.target.value as 'all' | 'provider' | 'rider' })
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs md:w-44"
                            >
                                <option value="all">All roles</option>
                                <option value="provider">Provider</option>
                                <option value="rider">Rider</option>
                            </select>
                            <Button size="sm" variant="outline" onClick={() => applyFilters({ q: query })}>
                                Apply search
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Stakeholder accounts</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {stakeholders.length === 0 ? (
                            <div className="text-sm text-muted-foreground">No stakeholders found for current filters.</div>
                        ) : (
                            stakeholders.map((stakeholder) => {
                                const isPending = stakeholder.approvedAt === null;
                                const isWorking = pendingActionId === stakeholder.id;

                                return (
                                    <div
                                        key={stakeholder.id}
                                        className="flex items-center justify-between rounded-md border p-3 text-sm"
                                    >
                                        <div className="space-y-1">
                                            <div className="font-medium">{stakeholder.name}</div>
                                            <div className="text-muted-foreground">{stakeholder.email}</div>
                                            <div className="flex items-center gap-2">
                                                <Badge variant="outline" className="capitalize">
                                                    {stakeholder.role}
                                                </Badge>
                                                <Badge variant={isPending ? 'secondary' : 'default'}>
                                                    {isPending ? 'Pending' : 'Approved'}
                                                </Badge>
                                            </div>
                                            <div className="text-muted-foreground">
                                                Created:{' '}
                                                {stakeholder.createdAt
                                                    ? new Date(stakeholder.createdAt).toLocaleString()
                                                    : 'unknown'}
                                            </div>
                                            {!isPending && (
                                                <div className="text-muted-foreground">
                                                    Approved:{' '}
                                                    {stakeholder.approvedAt
                                                        ? new Date(stakeholder.approvedAt).toLocaleString()
                                                        : 'unknown'}
                                                </div>
                                            )}
                                        </div>
                                        <Button
                                            size="sm"
                                            variant={isPending ? 'default' : 'outline'}
                                            disabled={pendingActionId !== null}
                                            onClick={() => runAction(stakeholder.id, isPending ? 'approve' : 'revoke')}
                                        >
                                            {isWorking && <Spinner className="mr-2" />}
                                            {isWorking
                                                ? isPending
                                                    ? 'Approving...'
                                                    : 'Revoking...'
                                                : isPending
                                                    ? 'Approve'
                                                    : 'Revoke'}
                                        </Button>
                                    </div>
                                );
                            })
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

StakeholdersPage.layout = {
    breadcrumbs: [
        {
            title: 'Stakeholders',
            href: '/admin/stakeholders',
        },
    ],
};
