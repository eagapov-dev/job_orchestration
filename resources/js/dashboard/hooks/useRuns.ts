import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import * as api from '../api/runs';

export function useRuns(params?: Parameters<typeof api.getRuns>[0]) {
    return useQuery({
        queryKey: ['runs', params],
        queryFn: () => api.getRuns(params),
    });
}

export function useRun(id: string) {
    return useQuery({
        queryKey: ['run', id],
        queryFn: () => api.getRun(id),
        enabled: !!id,
    });
}

export function useRunStatus(id: string, enabled = true) {
    return useQuery({
        queryKey: ['run-status', id],
        queryFn: () => api.getRunStatus(id),
        enabled: !!id && enabled,
        refetchInterval: (query) => {
            const status = query.state.data?.run_status;
            // Stop polling when workflow is terminal
            if (status && ['completed', 'failed', 'cancelled'].includes(status)) {
                return false;
            }
            return 2000; // Poll every 2 seconds
        },
    });
}

export function useRunTimeline(id: string) {
    return useQuery({
        queryKey: ['run-timeline', id],
        queryFn: () => api.getRunTimeline(id),
        enabled: !!id,
    });
}

export function useCancelRun() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({ id, reason }: { id: string; reason?: string }) =>
            api.cancelRun(id, reason),
        onSuccess: (_, { id }) => {
            queryClient.invalidateQueries({ queryKey: ['runs'] });
            queryClient.invalidateQueries({ queryKey: ['run', id] });
            queryClient.invalidateQueries({ queryKey: ['run-status', id] });
        },
    });
}

export function useRetryRun() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (id: string) => api.retryRun(id),
        onSuccess: (_, id) => {
            queryClient.invalidateQueries({ queryKey: ['runs'] });
            queryClient.invalidateQueries({ queryKey: ['run', id] });
            queryClient.invalidateQueries({ queryKey: ['run-status', id] });
        },
    });
}
