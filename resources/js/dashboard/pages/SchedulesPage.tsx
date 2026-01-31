import { useState } from 'react';
import { useSchedules, useToggleSchedule, useTriggerSchedule, useDeleteSchedule } from '../hooks/useSchedules';
import { useWorkflows } from '../hooks/useWorkflows';
import { Card, CardHeader, CardTitle } from '../components/common/Card';
import { Button } from '../components/common/Button';
import { Badge } from '../components/common/Badge';
import { PageSpinner } from '../components/common/Spinner';
import { formatRelativeTime } from '../utils/formatters';

export default function SchedulesPage() {
    const { data, isLoading, refetch } = useSchedules();
    const { data: workflows } = useWorkflows({ active_only: true });
    const toggleMutation = useToggleSchedule();
    const triggerMutation = useTriggerSchedule();
    const deleteMutation = useDeleteSchedule();

    const [showCreateModal, setShowCreateModal] = useState(false);

    if (isLoading) {
        return <PageSpinner />;
    }

    const handleToggle = async (id: string) => {
        await toggleMutation.mutateAsync(id);
        refetch();
    };

    const handleTrigger = async (id: string) => {
        await triggerMutation.mutateAsync(id);
        alert('Workflow triggered successfully!');
    };

    const handleDelete = async (id: string) => {
        if (confirm('Are you sure you want to delete this schedule?')) {
            await deleteMutation.mutateAsync(id);
            refetch();
        }
    };

    return (
        <div className="space-y-6">
            <div className="flex justify-between items-center">
                <p className="text-gray-600">
                    Manage scheduled workflow executions
                </p>
                <Button onClick={() => setShowCreateModal(true)}>
                    Create Schedule
                </Button>
            </div>

            <div className="grid gap-4">
                {data?.data.map((schedule) => (
                    <Card key={schedule.id}>
                        <div className="flex items-start justify-between">
                            <div className="flex-1">
                                <div className="flex items-center gap-3">
                                    <span className="text-lg font-semibold text-gray-900">
                                        {schedule.workflow?.name || 'Unknown Workflow'}
                                    </span>
                                    <Badge status={schedule.is_active ? 'completed' : 'cancelled'}>
                                        {schedule.is_active ? 'Active' : 'Inactive'}
                                    </Badge>
                                </div>
                                {schedule.description && (
                                    <p className="mt-1 text-sm text-gray-500">{schedule.description}</p>
                                )}
                                <div className="mt-3 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                    <div>
                                        <span className="text-gray-500">Cron:</span>
                                        <p className="font-mono text-xs bg-gray-100 px-2 py-1 rounded mt-1">
                                            {schedule.cron_expression}
                                        </p>
                                    </div>
                                    <div>
                                        <span className="text-gray-500">Next Run:</span>
                                        <p className="font-medium">
                                            {schedule.next_run_at
                                                ? formatRelativeTime(schedule.next_run_at)
                                                : '-'}
                                        </p>
                                    </div>
                                    <div>
                                        <span className="text-gray-500">Last Run:</span>
                                        <p className="font-medium">
                                            {schedule.last_run_at
                                                ? formatRelativeTime(schedule.last_run_at)
                                                : 'Never'}
                                        </p>
                                    </div>
                                    <div>
                                        <span className="text-gray-500">Total Runs:</span>
                                        <p className="font-medium">{schedule.run_count}</p>
                                    </div>
                                </div>
                            </div>
                            <div className="flex items-center gap-2 ml-4">
                                <Button
                                    variant="secondary"
                                    size="sm"
                                    onClick={() => handleTrigger(schedule.id)}
                                    loading={triggerMutation.isPending}
                                    disabled={!schedule.workflow?.is_active}
                                >
                                    Trigger Now
                                </Button>
                                <Button
                                    variant="secondary"
                                    size="sm"
                                    onClick={() => handleToggle(schedule.id)}
                                    loading={toggleMutation.isPending}
                                >
                                    {schedule.is_active ? 'Pause' : 'Resume'}
                                </Button>
                                <Button
                                    variant="danger"
                                    size="sm"
                                    onClick={() => handleDelete(schedule.id)}
                                    loading={deleteMutation.isPending}
                                >
                                    Delete
                                </Button>
                            </div>
                        </div>
                    </Card>
                ))}

                {(!data?.data || data.data.length === 0) && (
                    <Card>
                        <p className="text-center text-gray-500 py-8">
                            No scheduled workflows. Create one to automate workflow execution.
                        </p>
                    </Card>
                )}
            </div>

            {/* Create Modal */}
            {showCreateModal && (
                <CreateScheduleModal
                    workflows={workflows?.data || []}
                    onClose={() => setShowCreateModal(false)}
                    onCreated={() => {
                        setShowCreateModal(false);
                        refetch();
                    }}
                />
            )}
        </div>
    );
}

function CreateScheduleModal({
    workflows,
    onClose,
    onCreated,
}: {
    workflows: Array<{ id: string; name: string }>;
    onClose: () => void;
    onCreated: () => void;
}) {
    const [workflowId, setWorkflowId] = useState('');
    const [cronExpression, setCronExpression] = useState('0 * * * *');
    const [description, setDescription] = useState('');
    const [context, setContext] = useState('{}');
    const [isSubmitting, setIsSubmitting] = useState(false);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setIsSubmitting(true);

        try {
            const parsedContext = JSON.parse(context);
            const response = await fetch('/api/v1/schedules', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    workflow_id: workflowId,
                    cron_expression: cronExpression,
                    description: description || undefined,
                    context: Object.keys(parsedContext).length > 0 ? parsedContext : undefined,
                }),
            });

            if (!response.ok) {
                const data = await response.json();
                throw new Error(data.error || 'Failed to create schedule');
            }

            onCreated();
        } catch (error) {
            alert(error instanceof Error ? error.message : 'Failed to create schedule');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <Card className="w-full max-w-lg">
                <CardHeader>
                    <CardTitle>Create Schedule</CardTitle>
                </CardHeader>
                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Workflow
                        </label>
                        <select
                            value={workflowId}
                            onChange={(e) => setWorkflowId(e.target.value)}
                            required
                            className="w-full rounded-lg border-gray-300"
                        >
                            <option value="">Select a workflow...</option>
                            {workflows.map((w) => (
                                <option key={w.id} value={w.id}>
                                    {w.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Cron Expression
                        </label>
                        <input
                            type="text"
                            value={cronExpression}
                            onChange={(e) => setCronExpression(e.target.value)}
                            required
                            className="w-full rounded-lg border-gray-300 font-mono"
                            placeholder="0 * * * *"
                        />
                        <p className="text-xs text-gray-500 mt-1">
                            Examples: "* * * * *" (every minute), "0 * * * *" (every hour), "0 0 * * *" (daily)
                        </p>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Description (optional)
                        </label>
                        <input
                            type="text"
                            value={description}
                            onChange={(e) => setDescription(e.target.value)}
                            className="w-full rounded-lg border-gray-300"
                            placeholder="Daily report generation"
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Context (JSON, optional)
                        </label>
                        <textarea
                            value={context}
                            onChange={(e) => setContext(e.target.value)}
                            rows={3}
                            className="w-full rounded-lg border-gray-300 font-mono text-sm"
                            placeholder="{}"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-4">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancel
                        </Button>
                        <Button type="submit" loading={isSubmitting}>
                            Create
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    );
}
