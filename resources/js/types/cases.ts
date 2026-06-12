export interface CaseIntakePayload {
    patient_profile_id?: number | null;
    symptoms: string[];
    patient_attributes?: Record<string, unknown>;
    metadata?: Record<string, unknown>;
    minimization_scope?: string;
}

export interface CaseIntakeResponse {
    order_id: string;
    triage_level: number;
    triage_summary: string;
    has_blocking_alerts: boolean;
    alerts: Array<Record<string, unknown>>;
    next_action: string;
}
