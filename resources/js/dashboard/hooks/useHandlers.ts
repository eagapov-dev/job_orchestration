import { useQuery } from '@tanstack/react-query';
import * as api from '../api/handlers';

export function useHandlers() {
    return useQuery({
        queryKey: ['handlers'],
        queryFn: api.getHandlers,
        staleTime: 5 * 60 * 1000, // 5 minutes - handlers don't change often
        select: (data) => data.data,
    });
}
