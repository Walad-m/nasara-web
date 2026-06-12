export type ProviderQueueItem = {
    id: number;
    status: string;
    assignedAt: string | null;
    dueAt: string | null;
    order: {
        id: number | null;
        orderId: string | null;
        triageLevel: number | null;
        status: string | null;
    };
};

export type ProviderQueuePageProps = {
    openPool: ProviderQueueItem[];
    myAssignments: ProviderQueueItem[];
    recentIntakes: {
        id: number;
        orderId: string | null;
        triageLevel: number | null;
        status: string;
        summary: string | null;
        createdAt: string | null;
        claimAssignmentId: number | null;
    }[];
};
