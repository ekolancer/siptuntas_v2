export type Recommendation = {
    business_status: string;
    workflow_stage: string;
    lock_version: number;
    current_submission_id: number | null;
    current_review_id: number | null;
    current_finalization_id: number | null;
    submission: Submission | null;
    review: Review | null;
    finalization: Finalization | null;
    remaining_amount?: string | null;
    sla?: {
        days: number;
        category: string;
        paused: boolean;
        finished: boolean;
        days_remaining: number;
        days_overdue: number;
        finished_at: string | null;
        is_legacy_snapshot: boolean;
        historical?: boolean;
    } | null;
    id: number;
    content: string;
    kind: string;
    effective_baseline_amount: string | null;
    original_baseline_amount?: string | null;
    content_version: number;
};
export type Submission = {
    id: number;
    revision_no: number;
    submitted_at?: string;
    items: {
        recommendation_id: number;
        claimed_amount: string | null;
        followup_description: string;
    }[];
    attachments: {
        public_id: string;
        id: number;
        kind: string;
        description: string;
        external_url?: string;
        original_name?: string;
    }[];
};
export type Review = {
    id: number;
    revision_no: number;
    items: {
        recommendation_id: number;
        recommended_status: string;
        reviewed_amount: string | null;
        review_description: string;
        improvement_guidance?: string | null;
    }[];
};
export type Finalization = {
    id: number;
    items: {
        recommendation_id: number;
        final_status: string;
        recognized_amount: string | null;
        verification_description: string;
        amount_source: string;
        sla_pic_days?: number | null;
        sla_thresholds?: Record<string, string | number> | null;
    }[];
};
export type Finding = {
    public_id: string;
    id: number;
    title: string;
    description: string | null;
    audited_unit_id: number;
    handling_unit_id: number;
    original_amount: string | null;
    effective_baseline_amount: string | null;
    business_status: string;
    workflow_stage?: string;
    content_version: number;
    lock_version: number;
    recommendations: Recommendation[];
    report: {
        id: number;
        public_id: string;
        title: string;
        lifecycle_status: string;
    };
};
