export type Recommendation = {
    remaining_amount?: string | null;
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
    report: { id: number; public_id: string; title: string; lifecycle_status: string };
};
