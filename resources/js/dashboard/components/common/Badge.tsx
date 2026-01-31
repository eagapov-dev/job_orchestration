import { cn } from '../../utils/cn';
import { workflowStatusColors, jobStatusColors } from '../../utils/statusColors';
import type { WorkflowStatus, JobStatus } from '../../types';

interface BadgeProps {
    status: WorkflowStatus | JobStatus;
    type?: 'workflow' | 'job';
    className?: string;
    children?: React.ReactNode;
}

export function Badge({ status, type = 'workflow', className, children }: BadgeProps) {
    const colors = type === 'workflow' ? workflowStatusColors : jobStatusColors;
    const colorClass = colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800';

    return (
        <span className={cn('badge', colorClass, className)}>
            {children ?? status}
        </span>
    );
}
