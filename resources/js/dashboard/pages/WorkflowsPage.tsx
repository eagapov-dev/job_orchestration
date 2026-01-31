import { useState } from 'react';
import { Link } from 'react-router-dom';
import { PlusIcon } from '@heroicons/react/24/outline';
import { useWorkflows, useToggleWorkflow } from '../hooks/useWorkflows';
import { Card } from '../components/common/Card';
import { Button } from '../components/common/Button';
import { Badge } from '../components/common/Badge';
import { PageSpinner } from '../components/common/Spinner';
import { formatDate } from '../utils/formatters';

export default function WorkflowsPage() {
    const [showInactive, setShowInactive] = useState(false);
    const { data, isLoading, refetch } = useWorkflows({ active_only: !showInactive });
    const toggleMutation = useToggleWorkflow();

    if (isLoading) {
        return <PageSpinner />;
    }

    const handleToggle = async (id: string) => {
        await toggleMutation.mutateAsync(id);
        refetch();
    };

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div className="flex items-center gap-4">
                    <label className="flex items-center gap-2 text-sm text-gray-600">
                        <input
                            type="checkbox"
                            checked={showInactive}
                            onChange={(e) => setShowInactive(e.target.checked)}
                            className="rounded border-gray-300"
                        />
                        Show inactive workflows
                    </label>
                </div>
                <Link to="/workflows/new">
                    <Button>
                        <PlusIcon className="h-4 w-4 mr-2" />
                        Create Workflow
                    </Button>
                </Link>
            </div>

            <div className="grid gap-4">
                {data?.data.map((workflow) => (
                    <Card key={workflow.id}>
                        <div className="flex items-start justify-between">
                            <div className="flex-1">
                                <div className="flex items-center gap-3">
                                    <Link
                                        to={`/workflows/${workflow.id}`}
                                        className="text-lg font-semibold text-gray-900 hover:text-blue-600"
                                    >
                                        {workflow.name}
                                    </Link>
                                    <Badge status={workflow.is_active ? 'completed' : 'cancelled'}>
                                        {workflow.is_active ? 'Active' : 'Inactive'}
                                    </Badge>
                                    <span className="text-sm text-gray-500">v{workflow.version}</span>
                                </div>
                                <p className="mt-1 text-sm text-gray-500">
                                    {workflow.description || 'No description'}
                                </p>
                                <div className="mt-2 flex items-center gap-4 text-xs text-gray-400">
                                    <span>{workflow.definition.jobs.length} jobs</span>
                                    <span>Created {formatDate(workflow.created_at)}</span>
                                </div>
                            </div>
                            <div className="flex items-center gap-2">
                                <Button
                                    variant="secondary"
                                    size="sm"
                                    onClick={() => handleToggle(workflow.id)}
                                    loading={toggleMutation.isPending}
                                >
                                    {workflow.is_active ? 'Deactivate' : 'Activate'}
                                </Button>
                                <Link to={`/workflows/${workflow.id}`}>
                                    <Button size="sm">View</Button>
                                </Link>
                            </div>
                        </div>
                    </Card>
                ))}

                {(!data?.data || data.data.length === 0) && (
                    <Card>
                        <div className="text-center py-8">
                            <p className="text-gray-500 mb-4">
                                No workflows found.
                            </p>
                            <Link to="/workflows/new">
                                <Button>
                                    <PlusIcon className="h-4 w-4 mr-2" />
                                    Create Your First Workflow
                                </Button>
                            </Link>
                        </div>
                    </Card>
                )}
            </div>

            {data && data.meta?.last_page && data.meta.last_page > 1 && (
                <div className="flex justify-center gap-2">
                    <span className="text-sm text-gray-500">
                        Page {data.meta.current_page} of {data.meta.last_page}
                    </span>
                </div>
            )}
        </div>
    );
}
