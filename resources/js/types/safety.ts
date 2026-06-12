export interface SafetyAlert {
    severity: 'low' | 'medium' | 'high' | 'critical' | string;
    code: string;
    message: string;
    supporting_data?: Record<string, unknown>;
}

export interface ConflictProtocolMeta {
    appointment_cancelled: boolean;
    fulfillment_blocked: boolean;
    reroute_requested: boolean;
    triggered_by_user_id: number;
    reason?: string | null;
    triggered_at: string;
}
