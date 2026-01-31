import { TrashIcon, PlusIcon } from '@heroicons/react/24/outline';
import { Button } from '../common/Button';
import type { EditorNodeData, JobCondition } from '../../types';

interface NodePropertiesPanelProps {
    node: EditorNodeData | null;
    nodeId: string | null;
    onChange: (nodeId: string, data: Partial<EditorNodeData>) => void;
    onDelete: (nodeId: string) => void;
}

const OPERATORS = [
    { value: 'equals', label: '=' },
    { value: 'not_equals', label: '!=' },
    { value: '>', label: '>' },
    { value: '<', label: '<' },
    { value: '>=', label: '>=' },
    { value: '<=', label: '<=' },
    { value: 'in', label: 'in' },
    { value: 'not_in', label: 'not in' },
    { value: 'contains', label: 'contains' },
    { value: 'is_true', label: 'is true' },
    { value: 'is_false', label: 'is false' },
    { value: 'is_null', label: 'is null' },
    { value: 'is_not_null', label: 'is not null' },
];

export function NodePropertiesPanel({
    node,
    nodeId,
    onChange,
    onDelete,
}: NodePropertiesPanelProps) {
    if (!node || !nodeId) {
        return (
            <div className="w-80 bg-gray-50 border-l p-4">
                <p className="text-sm text-gray-500 text-center mt-10">
                    Select a job to edit its properties
                </p>
            </div>
        );
    }

    const updateField = <K extends keyof EditorNodeData>(
        field: K,
        value: EditorNodeData[K]
    ) => {
        onChange(nodeId, { [field]: value });
    };

    const addCondition = () => {
        const newCondition: JobCondition = {
            field: '',
            operator: 'equals',
            value: '',
        };
        updateField('conditions', [...node.conditions, newCondition]);
    };

    const updateCondition = (
        index: number,
        field: keyof JobCondition,
        value: string | unknown
    ) => {
        const newConditions = [...node.conditions];
        newConditions[index] = { ...newConditions[index], [field]: value };
        updateField('conditions', newConditions);
    };

    const removeCondition = (index: number) => {
        const newConditions = node.conditions.filter((_, i) => i !== index);
        updateField('conditions', newConditions);
    };

    return (
        <div className="w-80 bg-gray-50 border-l flex flex-col">
            <div className="p-4 border-b bg-white">
                <h3 className="font-semibold text-gray-900">Job Properties</h3>
                <p className="text-xs text-gray-500 mt-1 truncate">{node.handler}</p>
            </div>

            <div className="flex-1 overflow-y-auto p-4 space-y-4">
                {/* Name */}
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        Name
                    </label>
                    <input
                        type="text"
                        value={node.name}
                        onChange={(e) => updateField('name', e.target.value)}
                        className="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>

                {/* Timeout */}
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        Timeout (seconds)
                    </label>
                    <input
                        type="number"
                        min={1}
                        max={86400}
                        value={node.timeout}
                        onChange={(e) => updateField('timeout', parseInt(e.target.value) || 300)}
                        className="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>

                {/* Priority */}
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        Priority
                    </label>
                    <input
                        type="number"
                        min={0}
                        max={100}
                        value={node.priority}
                        onChange={(e) => updateField('priority', parseInt(e.target.value) || 0)}
                        className="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                    <p className="text-xs text-gray-500 mt-1">Higher priority jobs run first</p>
                </div>

                {/* Retries */}
                <div className="grid grid-cols-2 gap-3">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Max Retries
                        </label>
                        <input
                            type="number"
                            min={0}
                            max={10}
                            value={node.maxRetries}
                            onChange={(e) => updateField('maxRetries', parseInt(e.target.value) || 0)}
                            className="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Retry Delay (s)
                        </label>
                        <input
                            type="number"
                            min={0}
                            max={3600}
                            value={node.retryDelay}
                            onChange={(e) => updateField('retryDelay', parseInt(e.target.value) || 60)}
                            className="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>
                </div>

                {/* Retry Strategy */}
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        Retry Strategy
                    </label>
                    <select
                        value={node.retryStrategy}
                        onChange={(e) =>
                            updateField('retryStrategy', e.target.value as EditorNodeData['retryStrategy'])
                        }
                        className="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="fixed">Fixed delay</option>
                        <option value="linear">Linear backoff</option>
                        <option value="exponential">Exponential backoff</option>
                    </select>
                </div>

                {/* Conditions */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label className="block text-sm font-medium text-gray-700">
                            Conditions
                        </label>
                        <button
                            type="button"
                            onClick={addCondition}
                            className="text-xs text-blue-600 hover:text-blue-700 flex items-center gap-1"
                        >
                            <PlusIcon className="h-3 w-3" />
                            Add
                        </button>
                    </div>

                    {node.conditions.length === 0 && (
                        <p className="text-xs text-gray-500">
                            No conditions. Job will always run when dependencies are met.
                        </p>
                    )}

                    <div className="space-y-2">
                        {node.conditions.map((condition, index) => (
                            <div
                                key={index}
                                className="bg-white border rounded-md p-2 space-y-2"
                            >
                                <input
                                    type="text"
                                    placeholder="Field (e.g., ValidateOrder.total)"
                                    value={condition.field}
                                    onChange={(e) => updateCondition(index, 'field', e.target.value)}
                                    className="w-full px-2 py-1 border rounded text-xs focus:outline-none focus:ring-1 focus:ring-blue-500"
                                />
                                <div className="flex gap-2">
                                    <select
                                        value={condition.operator}
                                        onChange={(e) => updateCondition(index, 'operator', e.target.value)}
                                        className="flex-1 px-2 py-1 border rounded text-xs focus:outline-none focus:ring-1 focus:ring-blue-500"
                                    >
                                        {OPERATORS.map((op) => (
                                            <option key={op.value} value={op.value}>
                                                {op.label}
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        type="text"
                                        placeholder="Value"
                                        value={String(condition.value)}
                                        onChange={(e) => updateCondition(index, 'value', e.target.value)}
                                        className="flex-1 px-2 py-1 border rounded text-xs focus:outline-none focus:ring-1 focus:ring-blue-500"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => removeCondition(index)}
                                        className="p-1 text-red-500 hover:text-red-600"
                                    >
                                        <TrashIcon className="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            {/* Delete button */}
            <div className="p-4 border-t bg-white">
                <Button
                    variant="danger"
                    size="sm"
                    className="w-full"
                    onClick={() => onDelete(nodeId)}
                >
                    <TrashIcon className="h-4 w-4 mr-2" />
                    Delete Job
                </Button>
            </div>
        </div>
    );
}
