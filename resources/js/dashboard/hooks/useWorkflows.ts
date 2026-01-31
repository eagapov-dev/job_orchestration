import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import * as api from '../api/workflows';
import type { CreateWorkflowPayload } from '../types';

export function useWorkflows(params?: Parameters<typeof api.getWorkflows>[0]) {
    return useQuery({
        queryKey: ['workflows', params],
        queryFn: () => api.getWorkflows(params),
    });
}

export function useWorkflow(id: string) {
    return useQuery({
        queryKey: ['workflow', id],
        queryFn: () => api.getWorkflow(id),
        enabled: !!id,
    });
}

export function useWorkflowDag(id: string) {
    return useQuery({
        queryKey: ['workflow-dag', id],
        queryFn: () => api.getWorkflowDag(id),
        enabled: !!id,
    });
}

export function useStartWorkflow() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({
            id,
            context,
            triggeredBy,
        }: {
            id: string;
            context?: Record<string, unknown>;
            triggeredBy?: string;
        }) => api.startWorkflow(id, context, triggeredBy),
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['runs'] });
        },
    });
}

export function useToggleWorkflow() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (id: string) => api.toggleWorkflow(id),
        onSuccess: (_, id) => {
            queryClient.invalidateQueries({ queryKey: ['workflows'] });
            queryClient.invalidateQueries({ queryKey: ['workflow', id] });
        },
    });
}

export function useCreateWorkflow() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (payload: CreateWorkflowPayload) => api.createWorkflow(payload),
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['workflows'] });
        },
    });
}

export function useUpdateWorkflow() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({ id, payload }: { id: string; payload: CreateWorkflowPayload }) =>
            api.updateWorkflow(id, payload),
        onSuccess: (_, { id }) => {
            queryClient.invalidateQueries({ queryKey: ['workflows'] });
            queryClient.invalidateQueries({ queryKey: ['workflow', id] });
            queryClient.invalidateQueries({ queryKey: ['workflow-dag', id] });
        },
    });
}
