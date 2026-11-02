export type WorkspaceSummary = {
    id: number;
    name: string;
    slug: string;
    role: string;
    role_label: string;
    timezone?: string;
};

export type CurrentWorkspace = {
    id: number;
    name: string;
    slug: string;
    timezone: string;
    currency: string;
    brand_color: string;
    role: string;
    role_label: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type FlashProps = {
    invitation_url?: string;
};
