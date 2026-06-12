import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, HeartPulse, Sparkles } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Auth } from '@/types/auth';
import type { CaseIntakeResponse } from '@/types/cases';

type FormState = {
    symptoms: string;
    allergies: string;
    medications: string;
    notes: string;
};

export default function HealthUpdate() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [formState, setFormState] = useState<FormState>({
        symptoms: '',
        allergies: '',
        medications: '',
        notes: '',
    });
    const [processing, setProcessing] = useState(false);
    const [clientError, setClientError] = useState<string | null>(null);
    const [serverError, setServerError] = useState<string | null>(null);
    const [submission, setSubmission] = useState<CaseIntakeResponse | null>(null);

    const symptomsList = useMemo(
        () =>
            formState.symptoms
                .split(/\n|,/)
                .map((entry) => entry.trim())
                .filter(Boolean),
        [formState.symptoms],
    );

    const updateField = (field: keyof FormState, value: string): void => {
        setFormState((current) => ({
            ...current,
            [field]: value,
        }));
    };

    const getCsrfToken = (): string => {
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

        if (!token) {
            throw new Error('Missing CSRF token.');
        }

        return token;
    };

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setClientError(null);
        setServerError(null);
        setSubmission(null);

        if (symptomsList.length === 0) {
            setClientError('Add at least one symptom or concern before submitting.');
            return;
        }

        setProcessing(true);

        try {
            const response = await fetch('/cases/intake', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    symptoms: symptomsList,
                    patient_attributes: {
                        allergies: formState.allergies,
                        medications: formState.medications,
                        notes: formState.notes,
                    },
                    metadata: {
                        source: 'patient-dashboard',
                    },
                }),
            });

            if (!response.ok) {
                const payload = (await response.json().catch(() => null)) as
                    | { message?: string; errors?: Record<string, string[]> }
                    | null;

                if (payload?.errors) {
                    const firstMessage = Object.values(payload.errors).flat()[0];
                    setServerError(firstMessage ?? 'Unable to submit health update.');
                } else {
                    setServerError(payload?.message ?? 'Unable to submit health update.');
                }

                return;
            }

            const result = (await response.json()) as CaseIntakeResponse;
            setSubmission(result);
            setFormState({
                symptoms: '',
                allergies: '',
                medications: '',
                notes: '',
            });

            window.setTimeout(() => {
                router.visit('/notifications');
            }, 1200);
        } catch {
            setServerError('Unable to submit health update right now.');
        } finally {
            setProcessing(false);
        }
    };

    return (
        <>
            <Head title="Health update" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Share your health update"
                    description="Tell Nasara what is happening so the care workflow can respond quickly."
                />

                <section className="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                    <Card className="border-slate-200 bg-white">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <HeartPulse className="h-5 w-5 text-cyan-700" />
                                Health details
                            </CardTitle>
                            <CardDescription>
                                Add symptoms and any details you want the care team to know.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form className="space-y-5" onSubmit={handleSubmit}>
                                <div className="grid gap-2">
                                    <Label htmlFor="symptoms">Symptoms or concern</Label>
                                    <textarea
                                        id="symptoms"
                                        name="symptoms"
                                        value={formState.symptoms}
                                        onChange={(event) => updateField('symptoms', event.target.value)}
                                        rows={4}
                                        placeholder="Examples: fever, cough, headache"
                                        className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                    <InputError message={clientError ?? undefined} />
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="allergies">Allergies</Label>
                                        <Input
                                            id="allergies"
                                            name="allergies"
                                            value={formState.allergies}
                                            onChange={(event) => updateField('allergies', event.target.value)}
                                            placeholder="Penicillin, pollen, none"
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="medications">Current medications</Label>
                                        <Input
                                            id="medications"
                                            name="medications"
                                            value={formState.medications}
                                            onChange={(event) => updateField('medications', event.target.value)}
                                            placeholder="Ibuprofen, amoxicillin"
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="notes">Additional notes</Label>
                                    <textarea
                                        id="notes"
                                        name="notes"
                                        value={formState.notes}
                                        onChange={(event) => updateField('notes', event.target.value)}
                                        rows={4}
                                        placeholder="Anything else the team should know"
                                        className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>

                                {serverError && (
                                    <div className="rounded-md border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm text-destructive">
                                        {serverError}
                                    </div>
                                )}

                                <div className="flex flex-wrap items-center gap-3">
                                    <Button type="submit" disabled={processing}>
                                        {processing ? 'Submitting...' : 'Submit health update'}
                                        <ArrowRight className="h-4 w-4" />
                                    </Button>
                                    <Link href="/notifications" className="text-sm text-cyan-700 hover:underline">
                                        View notifications
                                    </Link>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        <Card className="border-slate-200 bg-gradient-to-br from-slate-950 to-cyan-950 text-white">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-white">
                                    <Sparkles className="h-5 w-5" />
                                    How Nasara uses it
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3 text-sm text-slate-200">
                                <p>We minimize the information first, then route it through the AI safety and triage pipeline.</p>
                                <p>That means the team sees the right details without exposing unnecessary data.</p>
                            </CardContent>
                        </Card>

                        <Card className="border-slate-200 bg-white">
                            <CardHeader>
                                <CardTitle>Preview</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3 text-sm text-slate-600">
                                <div>
                                    <div className="text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">
                                        Symptoms captured
                                    </div>
                                    <div>{symptomsList.length > 0 ? symptomsList.join(', ') : 'Nothing entered yet'}</div>
                                </div>

                                <div>
                                    <div className="text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">
                                        Signed in as
                                    </div>
                                    <div className="capitalize">{auth.user.role ?? 'patient'}</div>
                                </div>

                                {submission && (
                                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">
                                        <div className="font-semibold">Submitted successfully</div>
                                        <div>Order ID: {submission.order_id}</div>
                                        <div>Next action: {submission.next_action}</div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        <Card className="border-slate-200 bg-white">
                            <CardHeader>
                                <CardTitle>Patient tips</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm text-slate-600">
                                <p>Be specific about symptoms, onset, and anything that makes it better or worse.</p>
                                <p>If this is urgent or life-threatening, contact emergency services immediately.</p>
                            </CardContent>
                        </Card>
                    </div>
                </section>
            </div>
        </>
    );
}

HealthUpdate.layout = {
    breadcrumbs: [
        {
            title: 'Health update',
            href: '/health/update',
        },
    ],
};