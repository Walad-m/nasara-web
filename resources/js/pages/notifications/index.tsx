import { Head, router } from '@inertiajs/react';
import { CheckCheck, Mail, BellRing } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type NotificationItem = {
    id: string;
    type: string;
    data: {
        title?: string;
        message?: string;
        state?: string;
        actor_name?: string;
    };
    readAt: string | null;
    createdAt: string | null;
};

type Props = {
    notifications: NotificationItem[];
    unreadCount: number;
};

export default function NotificationsIndex({ notifications, unreadCount }: Props) {
    return (
        <>
            <Head title="Notifications" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Notifications"
                    description="In-app updates for approvals, revocations, and account events."
                />

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-4">
                        <div>
                            <CardTitle>Inbox</CardTitle>
                            <p className="text-sm text-muted-foreground">
                                {unreadCount} unread notification{unreadCount === 1 ? '' : 's'}
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            onClick={() => router.patch('/notifications/mark-all-read', {}, { preserveScroll: true })}
                        >
                            <CheckCheck className="mr-2 h-4 w-4" />
                            Mark all read
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {notifications.length === 0 ? (
                            <div className="text-sm text-muted-foreground">No notifications yet.</div>
                        ) : (
                            notifications.map((notification) => {
                                const unread = notification.readAt === null;

                                return (
                                    <div
                                        key={notification.id}
                                        className="flex items-start gap-3 rounded-md border p-4 text-sm"
                                    >
                                        <div className="rounded-full bg-muted p-2">
                                            {unread ? <BellRing className="h-4 w-4" /> : <Mail className="h-4 w-4" />}
                                        </div>
                                        <div className="flex-1 space-y-1">
                                            <div className="flex items-center gap-2">
                                                <div className="font-medium">
                                                    {notification.data.title ?? notification.type}
                                                </div>
                                                <Badge variant={unread ? 'default' : 'secondary'}>
                                                    {unread ? 'Unread' : 'Read'}
                                                </Badge>
                                            </div>
                                            <div className="text-muted-foreground">
                                                {notification.data.message}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {notification.createdAt
                                                    ? new Date(notification.createdAt).toLocaleString()
                                                    : 'Unknown time'}
                                                {notification.data.actor_name
                                                    ? ` • Updated by ${notification.data.actor_name}`
                                                    : ''}
                                            </div>
                                        </div>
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

NotificationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Notifications',
            href: '/notifications',
        },
    ],
};
