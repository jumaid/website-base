import type { WorkflowTone } from './ui';

export type CampaignStatus = 'planned' | 'active' | 'completed' | 'cancelled';

export type ValueOption<T = string> = { value: T; label: string };

export type CampaignRow = {
    id: number;
    reference: string;
    name: string;
    objective: string;
    objective_label: string;
    status: CampaignStatus;
    status_label: string;
    status_tone: WorkflowTone;
    starts_on: string | null;
    ends_on: string | null;
    budget_amount: string | null;
    notes: string | null;
    platform_ids: number[];
    platform_names: string[];
};

export type CampaignMetricRow = {
    id: number;
    campaign_platform_id: number | null;
    platform_name: string | null;
    recorded_on: string | null;
    impressions: number | null;
    reach: number | null;
    clicks: number | null;
    engagements: number | null;
    orders: number | null;
    revenue: string | null;
    notes: string | null;
    recorded_by_name: string | null;
};

export type MarketingMessageRow = {
    id: number;
    subject: string;
    body: string;
    link_url: string | null;
    channels: Array<'push' | 'mail'>;
    audience_label: string;
    status: 'queued' | 'sending' | 'sent' | 'failed';
    status_label: string;
    status_tone: WorkflowTone;
    recipients_count: number;
    emails_count: number;
    pushes_count: number;
    sent_at: string | null;
    created_at: string | null;
    sender_name: string | null;
    campaign: { id: number; name: string } | null;
    segment: { id: number; name: string } | null;
};

export type CampaignDetail = CampaignRow & {
    creator_name: string | null;
    metrics: CampaignMetricRow[];
    messages: MarketingMessageRow[];
};

export type CampaignPerformance = {
    budget: string | null;
    impressions: number;
    reach: number;
    clicks: number;
    engagements: number;
    reported_orders: number;
    reported_revenue: string;
};

export type CampaignFormOptions = {
    objective_options: ValueOption[];
    status_options: ValueOption<CampaignStatus>[];
    platform_options: ValueOption<number>[];
};

export type SegmentConsentRule = 'any' | 'consented' | 'opted_out';

export type SegmentRules = {
    customer_type: 'individual' | 'business' | null;
    country: string | null;
    has_account: boolean | null;
    marketing_consent: SegmentConsentRule;
};

export type CustomerSegmentRow = {
    id: number;
    name: string;
    description: string | null;
    rules: SegmentRules;
    rules_summary: string[];
    member_count: number;
};

export type SegmentMemberRow = {
    id: number;
    name: string;
    email: string | null;
    country: string | null;
    type: string;
    has_account: boolean;
    allows_marketing: boolean;
};

export type MessageFormOptions = {
    audience_options: Array<{
        value: number | null;
        label: string;
        size: number;
    }>;
    campaign_options: ValueOption<number>[];
};

export type MarketingPermissions = {
    can_create: boolean;
    can_update: boolean;
    can_delete: boolean;
    can_send: boolean;
};
