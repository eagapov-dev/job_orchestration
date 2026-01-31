import { memo } from 'react';
import { Handle, Position } from '@xyflow/react';
import {
    CheckCircleIcon,
    XCircleIcon,
    ClockIcon,
    PlayIcon,
    MinusCircleIcon,
    ExclamationTriangleIcon,
} from '@heroicons/react/24/solid';
import { cn } from '../../utils/cn';
import { dagNodeColors } from '../../utils/statusColors';
import type { JobStatus } from '../../types';

interface DagNodeData {
    name: string;
    handler: string;
    hasConditions: boolean;
    status: JobStatus;
    duration?: number | null;
    attempt?: number;
    error?: string | null;
}

interface DagNodeProps {
    data: DagNodeData;
}

const statusIcons: Record<JobStatus, typeof CheckCircleIcon> = {
    waiting: ClockIcon,
    pending: ClockIcon,
    queued: ClockIcon,
    running: PlayIcon,
    completed: CheckCircleIcon,
    failed: XCircleIcon,
    skipped: MinusCircleIcon,
    cancelled: XCircleIcon,
};

const statusIconColors: Record<JobStatus, string> = {
    waiting: 'text-gray-400',
    pending: 'text-gray-500',
    queued: 'text-blue-500',
    running: 'text-blue-600 animate-pulse',
    completed: 'text-green-600',
    failed: 'text-red-600',
    skipped: 'text-orange-500',
    cancelled: 'text-gray-500',
};

function DagNodeComponent({ data }: DagNodeProps) {
    const colors = dagNodeColors[data.status] || dagNodeColors.waiting;
    const Icon = statusIcons[data.status];

    return (
        <div
            className={cn(
                'px-4 py-3 rounded-lg border-2 shadow-sm min-w-[180px] bg-white',
                colors.border,
                colors.bg,
                data.status === 'running' && 'ring-2 ring-blue-400 ring-opacity-50'
            )}
        >
            <Handle type="target" position={Position.Top} className="!bg-gray-400" />

            <div className="flex items-center gap-2">
                <Icon className={cn('h-5 w-5', statusIconColors[data.status])} />
                <span className="font-medium text-sm text-gray-900 truncate">{data.name}</span>
            </div>

            <div className="text-xs text-gray-500 mt-1 truncate">{data.handler}</div>

            <div className="flex items-center gap-2 mt-2">
                {data.hasConditions && (
                    <span className="inline-flex items-center gap-1 text-xs text-amber-600">
                        <ExclamationTriangleIcon className="h-3 w-3" />
                        Conditional
                    </span>
                )}

                {data.attempt && data.attempt > 1 && (
                    <span className="text-xs text-gray-500">
                        Attempt {data.attempt}
                    </span>
                )}
            </div>

            {data.duration && (
                <div className="text-xs text-gray-400 mt-1">
                    {(data.duration / 1000).toFixed(2)}s
                </div>
            )}

            {data.error && (
                <div className="text-xs text-red-600 mt-1 truncate" title={data.error}>
                    {data.error}
                </div>
            )}

            <Handle type="source" position={Position.Bottom} className="!bg-gray-400" />
        </div>
    );
}

export const DagNode = memo(DagNodeComponent);
