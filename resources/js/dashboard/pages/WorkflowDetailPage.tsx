import { useState } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { PencilSquareIcon } from '@heroicons/react/24/outline';
import { useWorkflow, useWorkflowDag, useStartWorkflow } from '../hooks/useWorkflows';
import { Card, CardHeader, CardTitle } from '../components/common/Card';
import { Button } from '../components/common/Button';
import { Badge } from '../components/common/Badge';
import { PageSpinner } from '../components/common/Spinner';
import { DagViewer } from '../components/dag/DagViewer';
import { formatDate } from '../utils/formatters';

export default function WorkflowDetailPage() {
    const { id } = useParams<{ id: string }>();
    const navigate = useNavigate();
    const [showStartModal, setShowStartModal] = useState(false);
    const [context, setContext] = useState('{}');

    const { data: workflow, isLoading: workflowLoading } = useWorkflow(id!);
    const { data: dagData, isLoading: dagLoading } = useWorkflowDag(id!);
    const startMutation = useStartWorkflow();

    if (workflowLoading || dagLoading) {
        return <PageSpinner />;
    }

    if (!workflow || !dagData) {
        return (
            <Card>
                <p className="text-center text-gray-500 py-8">Workflow not found</p>
            </Card>
        );
    }

    const handleStart = async () => {
        try {
            const parsedContext = JSON.parse(context);
            const result = await startMutation.mutateAsync({
                id: id!,
                context: parsedContext,
                triggeredBy: 'dashboard',
            });
            navigate(`/runs/${result.data.id}`);
        } catch {
            alert('Invalid JSON context');
        }
    };

    return (
        <div className="space-y-6">
            {/* Header */}
            <Card>
                <div className="flex items-start justify-between">
                    <div>
                        <div className="flex items-center gap-3">
                            <h1 className="text-2xl font-bold text-gray-900">
                                {workflow.data.name}
                            </h1>
                            <Badge status={workflow.data.is_active ? 'completed' : 'cancelled'}>
                                {workflow.data.is_active ? 'Active' : 'Inactive'}
                            </Badge>
                            <span className="text-sm text-gray-500">v{workflow.data.version}</span>
                        </div>
                        <p className="mt-2 text-gray-600">
                            {workflow.data.description || 'No description'}
                        </p>
                        <div className="mt-4 flex items-center gap-6 text-sm text-gray-500">
                            <span>Created: {formatDate(workflow.data.created_at)}</span>
                            <span>Jobs: {workflow.data.jobs?.length || 0}</span>
                        </div>
                    </div>
                    <div className="flex gap-2">
                        <Link to={`/workflows/${id}/edit`}>
                            <Button variant="secondary">
                                <PencilSquareIcon className="h-4 w-4 mr-2" />
                                Edit
                            </Button>
                        </Link>
                        <Button
                            onClick={() => setShowStartModal(true)}
                            disabled={!workflow.data.is_active}
                        >
                            Start Workflow
                        </Button>
                    </div>
                </div>
            </Card>

            {/* DAG Visualization */}
            <Card>
                <CardHeader>
                    <CardTitle>Workflow DAG</CardTitle>
                </CardHeader>
                <DagViewer data={dagData} height={500} />
            </Card>

            {/* Jobs List */}
            <Card>
                <CardHeader>
                    <CardTitle>Jobs</CardTitle>
                </CardHeader>
                <div className="overflow-x-auto">
                    <table className="w-full">
                        <thead>
                            <tr className="text-left text-xs text-gray-500 uppercase border-b">
                                <th className="pb-3 font-medium">Name</th>
                                <th className="pb-3 font-medium">Handler</th>
                                <th className="pb-3 font-medium">Dependencies</th>
                                <th className="pb-3 font-medium">Priority</th>
                                <th className="pb-3 font-medium">Timeout</th>
                                <th className="pb-3 font-medium">Retries</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {workflow.data.jobs?.map((job) => (
                                <tr key={job.id} className="text-sm">
                                    <td className="py-3 font-medium">{job.name}</td>
                                    <td className="py-3 text-gray-600">{job.handler.split('\\').pop()}</td>
                                    <td className="py-3 text-gray-600">
                                        {job.dependencies.length > 0
                                            ? job.dependencies.join(', ')
                                            : '-'}
                                    </td>
                                    <td className="py-3">{job.priority}</td>
                                    <td className="py-3">{job.timeout}s</td>
                                    <td className="py-3">{job.max_retries}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            {/* Start Modal */}
            {showStartModal && (
                <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
                    <Card className="w-full max-w-lg">
                        <CardHeader>
                            <CardTitle>Start Workflow</CardTitle>
                        </CardHeader>
                        <div className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Context (JSON)
                                </label>
                                <textarea
                                    value={context}
                                    onChange={(e) => setContext(e.target.value)}
                                    rows={6}
                                    className="w-full rounded-lg border-gray-300 font-mono text-sm"
                                    placeholder='{"order_id": "123", "customer_email": "test@example.com"}'
                                />
                            </div>
                            <div className="flex justify-end gap-2">
                                <Button variant="secondary" onClick={() => setShowStartModal(false)}>
                                    Cancel
                                </Button>
                                <Button onClick={handleStart} loading={startMutation.isPending}>
                                    Start
                                </Button>
                            </div>
                        </div>
                    </Card>
                </div>
            )}
        </div>
    );
}
