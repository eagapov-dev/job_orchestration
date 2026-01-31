import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useRuns } from '../hooks/useRuns';
import { Card } from '../components/common/Card';
import { Badge } from '../components/common/Badge';
import { PageSpinner } from '../components/common/Spinner';
import { formatDate, formatDuration } from '../utils/formatters';
import type { WorkflowStatus } from '../types';

export default function RunsPage() {
    const [statusFilter, setStatusFilter] = useState<WorkflowStatus | ''>('');
    const { data, isLoading } = useRuns({
        status: statusFilter || undefined,
        per_page: 20,
    });

    if (isLoading) {
        return <PageSpinner />;
    }

    return (
        <div className="space-y-6">
            <div className="flex items-center gap-4">
                <label className="text-sm text-gray-600">Filter by status:</label>
                <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value as WorkflowStatus | '')}
                    className="rounded-lg border-gray-300 text-sm"
                >
                    <option value="">All</option>
                    <option value="pending">Pending</option>
                    <option value="running">Running</option>
                    <option value="completed">Completed</option>
                    <option value="failed">Failed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <Card padding={false}>
                <div className="overflow-x-auto">
                    <table className="w-full">
                        <thead>
                            <tr className="text-left text-xs text-gray-500 uppercase border-b bg-gray-50">
                                <th className="px-6 py-3 font-medium">Run ID</th>
                                <th className="px-6 py-3 font-medium">Workflow</th>
                                <th className="px-6 py-3 font-medium">Status</th>
                                <th className="px-6 py-3 font-medium">Triggered By</th>
                                <th className="px-6 py-3 font-medium">Started</th>
                                <th className="px-6 py-3 font-medium">Duration</th>
                                <th className="px-6 py-3 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {data?.data.map((run) => {
                                const duration = run.started_at && run.completed_at
                                    ? new Date(run.completed_at).getTime() - new Date(run.started_at).getTime()
                                    : null;

                                return (
                                    <tr key={run.id} className="hover:bg-gray-50">
                                        <td className="px-6 py-4">
                                            <code className="text-xs bg-gray-100 px-2 py-1 rounded">
                                                {run.id.slice(0, 8)}...
                                            </code>
                                        </td>
                                        <td className="px-6 py-4 font-medium">
                                            {run.workflow?.name || 'Unknown'}
                                        </td>
                                        <td className="px-6 py-4">
                                            <Badge status={run.status}>{run.status}</Badge>
                                        </td>
                                        <td className="px-6 py-4 text-gray-600">{run.triggered_by}</td>
                                        <td className="px-6 py-4 text-sm text-gray-500">
                                            {formatDate(run.started_at)}
                                        </td>
                                        <td className="px-6 py-4 text-sm text-gray-500">
                                            {formatDuration(duration)}
                                        </td>
                                        <td className="px-6 py-4">
                                            <Link
                                                to={`/runs/${run.id}`}
                                                className="text-blue-600 hover:text-blue-800 text-sm font-medium"
                                            >
                                                View
                                            </Link>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                {(!data?.data || data.data.length === 0) && (
                    <p className="text-center text-gray-500 py-8">No runs found</p>
                )}
            </Card>

            {data && data.meta?.last_page && data.meta.last_page > 1 && (
                <div className="flex justify-center gap-2">
                    <span className="text-sm text-gray-500">
                        Page {data.meta.current_page} of {data.meta.last_page} ({data.meta.total} total)
                    </span>
                </div>
            )}
        </div>
    );
}
