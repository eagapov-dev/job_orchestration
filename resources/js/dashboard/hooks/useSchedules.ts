import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import * as api from '../api/schedules';

export function useSchedules(params?: Parameters<typeof api.getSchedules>[0]) {
    return useQuery({
        queryKey: ['schedules', params],
        queryFn: () => api.getSchedules(params),
    });
}

export function useSchedule(id: string) {
    return useQuery({
        queryKey: ['schedule', id],
        queryFn: () => api.getSchedule(id),
        enabled: !!id,
    });
}

export function useCreateSchedule() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: api.createSchedule,
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['schedules'] });
        },
    });
}

export function useUpdateSchedule() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({
            id,
            ...data
        }: Parameters<typeof api.updateSchedule>[1] & { id: string }) =>
            api.updateSchedule(id, data),
        onSuccess: (_, { id }) => {
            queryClient.invalidateQueries({ queryKey: ['schedules'] });
            queryClient.invalidateQueries({ queryKey: ['schedule', id] });
        },
    });
}

export function useDeleteSchedule() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: api.deleteSchedule,
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['schedules'] });
        },
    });
}

export function useToggleSchedule() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: api.toggleSchedule,
        onSuccess: (_, id) => {
            queryClient.invalidateQueries({ queryKey: ['schedules'] });
            queryClient.invalidateQueries({ queryKey: ['schedule', id] });
        },
    });
}

export function useTriggerSchedule() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: api.triggerSchedule,
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['runs'] });
        },
    });
}
