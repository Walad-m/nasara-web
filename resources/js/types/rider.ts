export type RiderQueueItem = {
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

export type RiderQueuePageProps = {
    openPool: RiderQueueItem[];
    myAssignments: RiderQueueItem[];
};
