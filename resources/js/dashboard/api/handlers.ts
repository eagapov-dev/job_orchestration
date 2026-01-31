import { api } from './client';
import type { JobHandler } from '../types';

export async function getHandlers(): Promise<{ data: JobHandler[] }> {
    const { data } = await api.get('/handlers');
    return data;
}
