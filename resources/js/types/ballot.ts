export type Candidate = {
    id: number;
    name: string;
    party: string | null;
    ballot_number: string;
    photo_url: string | null;
};

export type Position = {
    name: string;
    max_selections: number;
    candidates: Candidate[];
};

export type BallotSelection = {
    position: string;
    candidate_id: number | number[];
};

export type BallotSubmission = {
    selections: BallotSelection[];
};

export type BallotResponse = {
    ballot_id: string;
    submitted_at: string;
    status: string;
};

export type BallotStats = {
    total: number;
    pending: number;
    transmitted: number;
};

export type ImportError = {
    row: number;
    field: string;
    message: string;
};

export type TransmissionLog = {
    id: number;
    batch_id: string;
    mode: 'stream' | 'flashdrive';
    started_at: string | null;
    completed_at: string | null;
    status: 'pending' | 'in_progress' | 'complete' | 'failed';
    error_message: string | null;
    chunks_total: number;
    chunks_confirmed: number;
    trigger_source: 'ballot_ui' | 'admin';
    created_at: string;
    updated_at: string;
};
