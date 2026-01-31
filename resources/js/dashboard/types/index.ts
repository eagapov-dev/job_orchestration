export type WorkflowStatus = 'pending' | 'running' | 'completed' | 'failed' | 'cancelled' | 'paused';
export type JobStatus = 'waiting' | 'pending' | 'queued' | 'running' | 'completed' | 'failed' | 'skipped' | 'cancelled';

export interface Workflow {
    id: string;
    name: string;
    description: string | null;
    definition: {
        jobs: string[];
        edges: Array<{ from: string; to: string }>;
    };
    default_context: Record<string, unknown>;
    is_active: boolean;
    version: number;
    jobs?: WorkflowJob[];
    created_at: string;
    updated_at: string;
}

export interface WorkflowJob {
    id: string;
    workflow_id: string;
    name: string;
    handler: string;
    config: Record<string, unknown>;
    dependencies: string[];
    conditions: Array<{
        field: string;
        operator: string;
        value: unknown;
    }>;
    priority: number;
    timeout: number;
    max_retries: number;
    retry_strategy: string;
    retry_delay: number;
}

export interface WorkflowRun {
    id: string;
    workflow_id: string;
    status: WorkflowStatus;
    context: Record<string, unknown>;
    result: Record<string, unknown> | null;
    started_at: string | null;
    completed_at: string | null;
    retry_count: number;
    error_message: string | null;
    triggered_by: string;
    workflow?: Workflow;
    job_executions?: JobExecution[];
    created_at: string;
    updated_at: string;
}

export interface JobExecution {
    id: string;
    workflow_run_id: string;
    workflow_job_id: string;
    status: JobStatus;
    attempt: number;
    input: Record<string, unknown>;
    output: Record<string, unknown> | null;
    queued_at: string | null;
    started_at: string | null;
    completed_at: string | null;
    duration_ms: number | null;
    error_message: string | null;
    workflow_job?: WorkflowJob;
}

export interface DagNode {
    id: string;
    name: string;
    handler: string;
    priority: number;
    has_conditions: boolean;
    timeout: number;
    max_retries: number;
}

export interface DagEdge {
    from: string;
    to: string;
}

export interface DagData {
    nodes: DagNode[];
    edges: DagEdge[];
}

export interface RunStatus {
    run_status: WorkflowStatus;
    jobs: Array<{
        job_id: string;
        name: string;
        status: JobStatus;
        attempt: number;
        started_at: string | null;
        completed_at: string | null;
        duration_ms: number | null;
        error: string | null;
        dependencies: string[];
    }>;
    progress: {
        completed: number;
        total: number;
    };
}

export interface WorkflowEvent {
    id: string;
    type: string;
    occurred_at: string;
    payload: Record<string, unknown>;
    job_execution_id: string | null;
}

export interface ScheduledWorkflow {
    id: string;
    workflow_id: string;
    cron_expression: string;
    context: Record<string, unknown> | null;
    description: string | null;
    is_active: boolean;
    last_run_at: string | null;
    next_run_at: string | null;
    run_count: number;
    workflow?: {
        id: string;
        name: string;
        is_active?: boolean;
    };
    created_at: string;
    updated_at: string;
}

export interface PaginatedResponse<T> {
    data: T[];
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        per_page: number;
        to: number | null;
        total: number;
    };
    links: {
        first: string;
        last: string;
        prev: string | null;
        next: string | null;
    };
}

// ─────────────────────────────────────────────────────────────
// Workflow Editor Types
// ─────────────────────────────────────────────────────────────

export interface JobHandler {
    class: string;
    name: string;
    category: string | null;
    description: string | null;
    default_queue: string | null;
    default_timeout: number | null;
}

export interface JobCondition {
    field: string;
    operator: string;
    value: unknown;
}

export interface EditorNodeData {
    name: string;
    handler: string;
    handlerName: string;
    config: Record<string, unknown>;
    conditions: JobCondition[];
    priority: number;
    timeout: number;
    maxRetries: number;
    retryStrategy: 'fixed' | 'linear' | 'exponential';
    retryDelay: number;
}

export interface CreateWorkflowPayload {
    name: string;
    description?: string;
    default_context?: Record<string, unknown>;
    jobs: WorkflowJobPayload[];
}

export interface WorkflowJobPayload {
    name: string;
    handler: string;
    dependencies: string[];
    conditions: JobCondition[];
    config: Record<string, unknown>;
    priority: number;
    timeout: number;
    max_retries: number;
    retry_strategy: string;
    retry_delay: number;
}
