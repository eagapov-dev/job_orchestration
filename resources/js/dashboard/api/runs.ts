import { api } from './client';
import type { WorkflowRun, RunStatus, WorkflowEvent, PaginatedResponse, WorkflowStatus } from '../types';

export async function getRuns(params?: {
    workflow_id?: string;
    status?: WorkflowStatus;
    triggered_by?: string;
    per_page?: number;
    page?: number;
}): Promise<PaginatedResponse<WorkflowRun>> {
    const { data } = await api.get('/runs', { params });
    return data;
}

export async function getRun(id: string): Promise<{ data: WorkflowRun; stats: Record<string, number> }> {
    const { data } = await api.get(`/runs/${id}`);
    return data;
}

export async function getRunStatus(id: string): Promise<RunStatus> {
    const { data } = await api.get(`/runs/${id}/status`);
    return data;
}

export async function getRunTimeline(id: string): Promise<{ data: WorkflowEvent[] }> {
    const { data } = await api.get(`/runs/${id}/timeline`);
    return data;
}

export async function cancelRun(id: string, reason?: string): Promise<{ message: string }> {
    const { data } = await api.post(`/runs/${id}/cancel`, { reason });
    return data;
}

export async function retryRun(id: string): Promise<{ message: string }> {
    const { data } = await api.post(`/runs/${id}/retry`);
    return data;
}
