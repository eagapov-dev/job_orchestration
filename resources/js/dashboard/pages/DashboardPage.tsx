import { Link } from 'react-router-dom';
import { useWorkflows } from '../hooks/useWorkflows';
import { useRuns } from '../hooks/useRuns';
import { Card, CardHeader, CardTitle } from '../components/common/Card';
import { Badge } from '../components/common/Badge';
import { PageSpinner } from '../components/common/Spinner';
import { formatRelativeTime } from '../utils/formatters';
import {
    CubeIcon,
    PlayIcon,
    CheckCircleIcon,
    XCircleIcon,
} from '@heroicons/react/24/outline';

export default function DashboardPage() {
    const { data: workflows, isLoading: workflowsLoading } = useWorkflows({ per_page: 5 });
    const { data: runs, isLoading: runsLoading } = useRuns({ per_page: 10 });

    if (workflowsLoading || runsLoading || !workflows || !runs) {
        return <PageSpinner />;
    }

    const stats = {
        totalWorkflows: workflows.meta?.total || 0,
        totalRuns: runs.meta?.total || 0,
        completedRuns: runs.data?.filter((r) => r.status === 'completed').length || 0,
        failedRuns: runs.data?.filter((r) => r.status === 'failed').length || 0,
    };

    return (
        <div className="space-y-6">
            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                <Card>
                    <div className="flex items-center gap-4">
                        <div className="p-3 bg-blue-100 rounded-lg">
                            <CubeIcon className="h-6 w-6 text-blue-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Total Workflows</p>
                            <p className="text-2xl font-bold">{stats.totalWorkflows}</p>
                        </div>
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center gap-4">
                        <div className="p-3 bg-purple-100 rounded-lg">
                            <PlayIcon className="h-6 w-6 text-purple-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Total Runs</p>
                            <p className="text-2xl font-bold">{stats.totalRuns}</p>
                        </div>
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center gap-4">
                        <div className="p-3 bg-green-100 rounded-lg">
                            <CheckCircleIcon className="h-6 w-6 text-green-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Completed</p>
                            <p className="text-2xl font-bold">{stats.completedRuns}</p>
                        </div>
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center gap-4">
                        <div className="p-3 bg-red-100 rounded-lg">
                            <XCircleIcon className="h-6 w-6 text-red-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Failed</p>
                            <p className="text-2xl font-bold">{stats.failedRuns}</p>
                        </div>
                    </div>
                </Card>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {/* Recent Workflows */}
                <Card>
                    <CardHeader>
                        <CardTitle>Active Workflows</CardTitle>
                        <Link to="/workflows" className="text-sm text-blue-600 hover:text-blue-800">
                            View all
                        </Link>
                    </CardHeader>
                    <div className="space-y-3">
                        {workflows?.data.slice(0, 5).map((workflow) => (
                            <Link
                                key={workflow.id}
                                to={`/workflows/${workflow.id}`}
                                className="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                <div>
                                    <p className="font-medium text-gray-900">{workflow.name}</p>
                                    <p className="text-sm text-gray-500">{workflow.description || 'No description'}</p>
                                </div>
                                <Badge status={workflow.is_active ? 'completed' : 'cancelled'}>
                                    {workflow.is_active ? 'Active' : 'Inactive'}
                                </Badge>
                            </Link>
                        ))}
                        {(!workflows?.data || workflows.data.length === 0) && (
                            <p className="text-gray-500 text-center py-4">No workflows yet</p>
                        )}
                    </div>
                </Card>

                {/* Recent Runs */}
                <Card>
                    <CardHeader>
                        <CardTitle>Recent Runs</CardTitle>
                        <Link to="/runs" className="text-sm text-blue-600 hover:text-blue-800">
                            View all
                        </Link>
                    </CardHeader>
                    <div className="space-y-3">
                        {runs?.data.slice(0, 5).map((run) => (
                            <Link
                                key={run.id}
                                to={`/runs/${run.id}`}
                                className="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                <div>
                                    <p className="font-medium text-gray-900">
                                        {run.workflow?.name || 'Unknown Workflow'}
                                    </p>
                                    <p className="text-sm text-gray-500">
                                        {formatRelativeTime(run.created_at)} · {run.triggered_by}
                                    </p>
                                </div>
                                <Badge status={run.status}>{run.status}</Badge>
                            </Link>
                        ))}
                        {(!runs?.data || runs.data.length === 0) && (
                            <p className="text-gray-500 text-center py-4">No runs yet</p>
                        )}
                    </div>
                </Card>
            </div>
        </div>
    );
}
