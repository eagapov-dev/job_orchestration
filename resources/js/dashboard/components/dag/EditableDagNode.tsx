import { memo } from 'react';
import { Handle, Position } from '@xyflow/react';
import {
    CubeIcon,
    ExclamationTriangleIcon,
    PencilSquareIcon,
} from '@heroicons/react/24/outline';
import { cn } from '../../utils/cn';
import type { EditorNodeData } from '../../types';

interface EditableDagNodeData extends EditorNodeData {
    selected?: boolean;
    onSelect?: (id: string) => void;
}

interface EditableDagNodeProps {
    data: EditableDagNodeData;
    id: string;
}

function EditableDagNodeComponent({ data, id }: EditableDagNodeProps) {
    const hasConditions = data.conditions && data.conditions.length > 0;

    return (
        <div
            className={cn(
                'px-4 py-3 rounded-lg border-2 shadow-sm min-w-[180px] bg-white cursor-pointer transition-all',
                'border-gray-300 hover:border-blue-400 hover:shadow-md',
                data.selected && 'border-blue-500 ring-2 ring-blue-200'
            )}
            onClick={() => data.onSelect?.(id)}
        >
            <Handle
                type="target"
                position={Position.Top}
                className="!bg-blue-500 !w-3 !h-3"
            />

            <div className="flex items-center gap-2">
                <CubeIcon className="h-5 w-5 text-blue-600" />
                <span className="font-medium text-sm text-gray-900 truncate flex-1">
                    {data.name}
                </span>
                <PencilSquareIcon className="h-4 w-4 text-gray-400 hover:text-blue-500" />
            </div>

            <div className="text-xs text-gray-500 mt-1 truncate">{data.handlerName}</div>

            <div className="flex items-center gap-2 mt-2 flex-wrap">
                {hasConditions && (
                    <span className="inline-flex items-center gap-1 text-xs text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded">
                        <ExclamationTriangleIcon className="h-3 w-3" />
                        Conditional
                    </span>
                )}

                {data.maxRetries > 0 && (
                    <span className="text-xs text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded">
                        {data.maxRetries} retries
                    </span>
                )}

                {data.timeout && (
                    <span className="text-xs text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded">
                        {data.timeout}s timeout
                    </span>
                )}
            </div>

            <Handle
                type="source"
                position={Position.Bottom}
                className="!bg-blue-500 !w-3 !h-3"
            />
        </div>
    );
}

export const EditableDagNode = memo(EditableDagNodeComponent);
