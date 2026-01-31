import { api } from './client';
import type { ScheduledWorkflow, WorkflowRun, PaginatedResponse } from '../types';

export async function getSchedules(params?: {
    active_only?: boolean;
    workflow_id?: string;
    per_page?: number;
    page?: number;
}): Promise<PaginatedResponse<ScheduledWorkflow>> {
    const { data } = await api.get('/schedules', { params });
    return data;
}

export async function getSchedule(id: string): Promise<{
    data: ScheduledWorkflow;
    meta: { cron_description: string; next_runs: string[] };
    recent_runs: WorkflowRun[];
}> {
    const { data } = await api.get(`/schedules/${id}`);
    return data;
}

export async function createSchedule(payload: {
    workflow_id: string;
    cron_expression: string;
    context?: Record<string, unknown>;
    description?: string;
    is_active?: boolean;
}): Promise<{ data: ScheduledWorkflow; message: string }> {
    const { data } = await api.post('/schedules', payload);
    return data;
}

export async function updateSchedule(
    id: string,
    payload: Partial<{
        cron_expression: string;
        context: Record<string, unknown>;
        description: string;
        is_active: boolean;
    }>
): Promise<{ data: ScheduledWorkflow; message: string }> {
    const { data } = await api.put(`/schedules/${id}`, payload);
    return data;
}

export async function deleteSchedule(id: string): Promise<{ message: string }> {
    const { data } = await api.delete(`/schedules/${id}`);
    return data;
}

export async function toggleSchedule(id: string): Promise<{ data: ScheduledWorkflow; message: string }> {
    const { data } = await api.post(`/schedules/${id}/toggle`);
    return data;
}

export async function triggerSchedule(id: string): Promise<{ data: WorkflowRun; message: string }> {
    const { data } = await api.post(`/schedules/${id}/trigger`);
    return data;
}

export async function validateCron(cron_expression: string): Promise<{
    valid: boolean;
    description?: string;
    next_runs?: string[];
    message?: string;
}> {
    const { data } = await api.post('/schedules/validate-cron', { cron_expression });
    return data;
}
