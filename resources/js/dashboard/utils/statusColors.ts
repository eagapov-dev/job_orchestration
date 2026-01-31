import type { WorkflowStatus, JobStatus } from '../types';

export const workflowStatusColors: Record<WorkflowStatus, string> = {
    pending: 'bg-gray-100 text-gray-800',
    running: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
    cancelled: 'bg-gray-100 text-gray-600',
    paused: 'bg-yellow-100 text-yellow-800',
};

export const jobStatusColors: Record<JobStatus, string> = {
    waiting: 'bg-gray-100 text-gray-600',
    pending: 'bg-gray-100 text-gray-800',
    queued: 'bg-blue-50 text-blue-700',
    running: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
    skipped: 'bg-orange-100 text-orange-800',
    cancelled: 'bg-gray-100 text-gray-600',
};

export const dagNodeColors: Record<JobStatus, { border: string; bg: string }> = {
    waiting: { border: 'border-gray-300', bg: 'bg-gray-50' },
    pending: { border: 'border-gray-400', bg: 'bg-gray-100' },
    queued: { border: 'border-blue-300', bg: 'bg-blue-50' },
    running: { border: 'border-blue-500', bg: 'bg-blue-100' },
    completed: { border: 'border-green-500', bg: 'bg-green-50' },
    failed: { border: 'border-red-500', bg: 'bg-red-50' },
    skipped: { border: 'border-orange-400', bg: 'bg-orange-50' },
    cancelled: { border: 'border-gray-500', bg: 'bg-gray-100' },
};
