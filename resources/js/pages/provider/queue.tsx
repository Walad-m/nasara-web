import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ProviderQueuePageProps } from '@/types/provider';

function QueueCard({
    item,
    action,
}: {
    item: ProviderQueuePageProps['openPool'][number];
    action?: React.ReactNode;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center justify-between text-base">
                    <span>{item.order.orderId ?? `Order #${item.order.id}`}</span>
                    <Badge variant="secondary">Triage {item.order.triageLevel ?? '-'}</Badge>
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3 text-sm text-muted-foreground">
                <div>Status: {item.status}</div>
                <div>Order status: {item.order.status ?? '-'}</div>
                <div>Due: {item.dueAt ? new Date(item.dueAt).toLocaleString() : 'Not set'}</div>
                {action}
            </CardContent>
        </Card>
    );
}

export default function ProviderQueue({ openPool, myAssignments, recentIntakes }: ProviderQueuePageProps) {
    return (
        <>
            <Head title="Provider Queue" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Provider queue"
                    description="Accept, process, or reroute safety-critical assignments."
                />

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-3">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">Open pool</h2>
                        {openPool.length === 0 ? (
                            <Card>
                                <CardContent className="p-4 text-sm text-muted-foreground">No open assignments.</CardContent>
                            </Card>
                        ) : (
                            openPool.map((item) => (
                                <QueueCard
                                    key={item.id}
                                    item={item}
                                    action={
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                router.patch(`/provider/assignments/${item.id}/accept`, {}, { preserveScroll: true })
                                            }
                                        >
                                            Accept
                                        </Button>
                                    }
                                />
                            ))
                        )}
                    </section>

                    <section className="space-y-3">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">My assignments</h2>
                        {myAssignments.length === 0 ? (
                            <Card>
                                <CardContent className="p-4 text-sm text-muted-foreground">No active assignments.</CardContent>
                            </Card>
                        ) : (
                            myAssignments.map((item) => (
                                <QueueCard
                                    key={item.id}
                                    item={item}
                                    action={
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                router.patch(`/provider/assignments/${item.id}/decline`, {}, { preserveScroll: true })
                                            }
                                        >
                                            Decline and reroute
                                        </Button>
                                    }
                                />
                            ))
                        )}
                    </section>
                </div>

                <section className="space-y-3">
                    <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">Recent patient updates</h2>
                    {recentIntakes.length === 0 ? (
                        <Card>
                            <CardContent className="p-4 text-sm text-muted-foreground">No recent health updates.</CardContent>
                        </Card>
                    ) : (
                        <div className="grid gap-3 lg:grid-cols-2">
                            {recentIntakes.map((item) => (
                                <Card key={item.id}>
                                    <CardHeader>
                                        <CardTitle className="flex items-center justify-between text-base">
                                            <span>{item.orderId ?? `Order #${item.id}`}</span>
                                            <Badge variant="outline">Triage {item.triageLevel ?? '-'}</Badge>
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-2 text-sm text-muted-foreground">
                                        <div>Status: {item.status}</div>
                                        <div>{item.summary ?? 'No summary provided yet.'}</div>
                                        <div>
                                            Created:{' '}
                                            {item.createdAt ? new Date(item.createdAt).toLocaleString() : 'Unknown'}
                                        </div>
                                        {item.claimAssignmentId ? (
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    router.patch(`/provider/assignments/${item.claimAssignmentId}/accept`, {}, { preserveScroll: true })
                                                }
                                            >
                                                Claim this case
                                            </Button>
                                        ) : (
                                            <div className="text-xs text-muted-foreground">No pending assignment to claim yet.</div>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ProviderQueue.layout = {
    breadcrumbs: [
        {
            title: 'Provider queue',
            href: '/provider/queue',
        },
    ],
};
