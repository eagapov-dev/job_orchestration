import { api } from './client';
import type { Workflow, DagData, WorkflowRun, PaginatedResponse, CreateWorkflowPayload } from '../types';

export async function getWorkflows(params?: {
    active_only?: boolean;
    per_page?: number;
    page?: number;
}): Promise<PaginatedResponse<Workflow>> {
    const { data } = await api.get('/workflows', { params });
    return data;
}

export async function getWorkflow(id: string): Promise<{ data: Workflow; meta: Record<string, unknown> }> {
    const { data } = await api.get(`/workflows/${id}`);
    return data;
}

export async function getWorkflowDag(id: string): Promise<DagData> {
    const { data } = await api.get(`/workflows/${id}/dag`);
    return data;
}

export async function startWorkflow(
    id: string,
    context: Record<string, unknown> = {},
    triggeredBy = 'dashboard'
): Promise<{ data: WorkflowRun; message: string }> {
    const { data } = await api.post(`/workflows/${id}/start`, {
        context,
        triggered_by: triggeredBy,
    });
    return data;
}

export async function toggleWorkflow(id: string): Promise<{ data: Workflow; message: string }> {
    const { data } = await api.post(`/workflows/${id}/toggle`);
    return data;
}

export async function deleteWorkflow(id: string): Promise<{ message: string }> {
    const { data } = await api.delete(`/workflows/${id}`);
    return data;
}

export async function createWorkflow(
    payload: CreateWorkflowPayload
): Promise<{ data: Workflow; message: string }> {
    const { data } = await api.post('/workflows', payload);
    return data;
}

export async function updateWorkflow(
    id: string,
    payload: CreateWorkflowPayload
): Promise<{ data: Workflow; message: string }> {
    const { data } = await api.put(`/workflows/${id}`, payload);
    return data;
}
