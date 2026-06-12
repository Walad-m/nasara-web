import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { RiderQueuePageProps } from '@/types/rider';

function QueueCard({
    item,
    action,
}: {
    item: RiderQueuePageProps['openPool'][number];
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

export default function RiderQueue({ openPool, myAssignments }: RiderQueuePageProps) {
    return (
        <>
            <Head title="Rider Queue" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Rider queue"
                    description="Manage medicine delivery assignments and reroute when required."
                />

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-3">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">Open pool</h2>
                        {openPool.length === 0 ? (
                            <Card>
                                <CardContent className="p-4 text-sm text-muted-foreground">No open deliveries.</CardContent>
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
                                                router.patch(`/rider/assignments/${item.id}/accept`, {}, { preserveScroll: true })
                                            }
                                        >
                                            Accept delivery
                                        </Button>
                                    }
                                />
                            ))
                        )}
                    </section>

                    <section className="space-y-3">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">My deliveries</h2>
                        {myAssignments.length === 0 ? (
                            <Card>
                                <CardContent className="p-4 text-sm text-muted-foreground">No active deliveries.</CardContent>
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
                                                router.patch(`/rider/assignments/${item.id}/decline`, {}, { preserveScroll: true })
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
            </div>
        </>
    );
}

RiderQueue.layout = {
    breadcrumbs: [
        {
            title: 'Rider queue',
            href: '/rider/queue',
        },
    ],
};
