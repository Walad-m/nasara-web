import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { AiStatusPageProps } from '@/types/admin';

function BoolBadge({ value }: { value: boolean }) {
    return value ? <Badge>Yes</Badge> : <Badge variant="secondary">No</Badge>;
}

export default function AiStatus({ ai }: AiStatusPageProps) {
    const triageBreaker = ai.circuitBreaker.triage;
    const safetyBreaker = ai.circuitBreaker.safety;

    return (
        <>
            <Head title="AI Status" />

            <div className="space-y-6 p-4">
                <Heading title="AI status" description="Verify provider configuration and active agent bindings." />

                <Card>
                    <CardHeader>
                        <CardTitle>Runtime mode</CardTitle>
                    </CardHeader>
                    <CardContent className="flex items-center gap-3">
                        <span className="text-sm text-muted-foreground">Current mode:</span>
                        <Badge variant={ai.activeMode === 'ai' ? 'default' : 'secondary'}>
                            {ai.activeMode === 'ai' ? 'AI Active' : 'Fallback Active'}
                        </Badge>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => router.patch('/admin/ai-status/breaker/all/reset', {}, { preserveScroll: true })}
                        >
                            Reset all breakers
                        </Button>
                    </CardContent>
                </Card>

                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Provider config</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div className="flex items-center justify-between">
                                <span>AI enabled</span>
                                <BoolBadge value={ai.enabled} />
                            </div>
                            <div className="flex items-center justify-between">
                                <span>Gemini key configured</span>
                                <BoolBadge value={ai.geminiKeyConfigured} />
                            </div>
                            <div className="flex items-center justify-between">
                                <span>Provider</span>
                                <Badge variant="outline">{ai.provider}</Badge>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Bound agents</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div>
                                <div className="text-muted-foreground">Triage agent class</div>
                                <div className="break-all font-mono text-xs">{ai.triageAgentClass}</div>
                            </div>
                            <div>
                                <div className="text-muted-foreground">Safety agent class</div>
                                <div className="break-all font-mono text-xs">{ai.safetyAgentClass}</div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center justify-between">
                                <span>Triage breaker</span>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.patch('/admin/ai-status/breaker/triage/reset', {}, { preserveScroll: true })
                                    }
                                >
                                    Reset
                                </Button>
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div className="flex items-center justify-between">
                                <span>Open</span>
                                <BoolBadge value={triageBreaker.is_open} />
                            </div>
                            <div className="flex items-center justify-between">
                                <span>Failure count</span>
                                <Badge variant="outline">{triageBreaker.failure_count}</Badge>
                            </div>
                            <div className="text-muted-foreground">
                                Open until: {triageBreaker.open_until ? new Date(triageBreaker.open_until).toLocaleString() : 'N/A'}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center justify-between">
                                <span>Safety breaker</span>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.patch('/admin/ai-status/breaker/safety/reset', {}, { preserveScroll: true })
                                    }
                                >
                                    Reset
                                </Button>
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div className="flex items-center justify-between">
                                <span>Open</span>
                                <BoolBadge value={safetyBreaker.is_open} />
                            </div>
                            <div className="flex items-center justify-between">
                                <span>Failure count</span>
                                <Badge variant="outline">{safetyBreaker.failure_count}</Badge>
                            </div>
                            <div className="text-muted-foreground">
                                Open until: {safetyBreaker.open_until ? new Date(safetyBreaker.open_until).toLocaleString() : 'N/A'}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

AiStatus.layout = {
    breadcrumbs: [
        {
            title: 'AI status',
            href: '/admin/ai-status',
        },
    ],
};
