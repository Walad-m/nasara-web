export type AdminAlertItem = {
    id: number;
    status: string;
    dueAt: string | null;
    orderId: string | null;
};

export type AdminAlertsPageProps = {
    totals: {
        provider: number;
        rider: number;
        pendingStakeholders: number;
    };
    providerStalled: AdminAlertItem[];
    riderStalled: AdminAlertItem[];
    pendingStakeholders: {
        id: number;
        name: string;
        email: string;
        role: string;
        createdAt: string | null;
    }[];
};

export type AiStatusPageProps = {
    ai: {
        enabled: boolean;
        provider: string;
        geminiKeyConfigured: boolean;
        triageAgentClass: string;
        safetyAgentClass: string;
        activeMode: 'ai' | 'fallback';
        circuitBreaker: {
            triage: {
                is_open: boolean;
                failure_count: number;
                open_until: string | null;
            };
            safety: {
                is_open: boolean;
                failure_count: number;
                open_until: string | null;
            };
        };
    };
};

export type AdminStakeholderItem = {
    id: number;
    name: string;
    email: string;
    role: 'provider' | 'rider' | string;
    approvedAt: string | null;
    createdAt: string | null;
};

export type AdminStakeholdersPageProps = {
    filters: {
        status: 'pending' | 'approved';
        role: 'all' | 'provider' | 'rider';
        q: string;
    };
    totals: {
        pending: number;
        approved: number;
    };
    stakeholders: AdminStakeholderItem[];
};
