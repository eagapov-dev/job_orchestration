import { useParams } from 'react-router-dom';
import { useRun, useRunStatus, useRunTimeline, useCancelRun, useRetryRun } from '../hooks/useRuns';
import { useWorkflowDag } from '../hooks/useWorkflows';
import { Card, CardHeader, CardTitle } from '../components/common/Card';
import { Button } from '../components/common/Button';
import { Badge } from '../components/common/Badge';
import { PageSpinner } from '../components/common/Spinner';
import { DagViewer } from '../components/dag/DagViewer';
import { formatDate, formatDuration } from '../utils/formatters';

export default function RunDetailPage() {
    const { id } = useParams<{ id: string }>();
    const { data: run, isLoading: runLoading } = useRun(id!);
    const { data: status } = useRunStatus(id!);
    const { data: timeline } = useRunTimeline(id!);
    const { data: dagData, isLoading: dagLoading } = useWorkflowDag(run?.data.workflow_id || '');

    const cancelMutation = useCancelRun();
    const retryMutation = useRetryRun();

    if (runLoading) {
        return <PageSpinner />;
    }

    if (!run) {
        return (
            <Card>
                <p className="text-center text-gray-500 py-8">Run not found</p>
            </Card>
        );
    }

    const canCancel = ['pending', 'running'].includes(run.data.status);
    const canRetry = run.data.status === 'failed';

    const duration = run.data.started_at && run.data.completed_at
        ? new Date(run.data.completed_at).getTime() - new Date(run.data.started_at).getTime()
        : null;

    return (
        <div className="space-y-6">
            {/* Header */}
            <Card>
                <div className="flex items-start justify-between">
                    <div>
                        <div className="flex items-center gap-3">
                            <h1 className="text-2xl font-bold text-gray-900">
                                {run.data.workflow?.name || 'Workflow Run'}
                            </h1>
                            <Badge status={run.data.status}>{run.data.status}</Badge>
                        </div>
                        <p className="mt-2 text-sm text-gray-500">
                            Run ID: <code className="bg-gray-100 px-2 py-0.5 rounded">{run.data.id}</code>
                        </p>
                        <div className="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                            <div>
                                <span className="text-gray-500">Triggered by:</span>
                                <p className="font-medium">{run.data.triggered_by}</p>
                            </div>
                            <div>
                                <span className="text-gray-500">Started:</span>
                                <p className="font-medium">{formatDate(run.data.started_at)}</p>
                            </div>
                            <div>
                                <span className="text-gray-500">Completed:</span>
                                <p className="font-medium">{formatDate(run.data.completed_at)}</p>
                            </div>
                            <div>
                                <span className="text-gray-500">Duration:</span>
                                <p className="font-medium">{formatDuration(duration)}</p>
                            </div>
                        </div>
                        {run.data.error_message && (
                            <div className="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg">
                                <p className="text-sm text-red-800">{run.data.error_message}</p>
                            </div>
                        )}
                    </div>
                    <div className="flex gap-2">
                        {canCancel && (
                            <Button
                                variant="danger"
                                onClick={() => cancelMutation.mutate({ id: id! })}
                                loading={cancelMutation.isPending}
                            >
                                Cancel
                            </Button>
                        )}
                        {canRetry && (
                            <Button
                                onClick={() => retryMutation.mutate(id!)}
                                loading={retryMutation.isPending}
                            >
                                Retry
                            </Button>
                        )}
                    </div>
                </div>
            </Card>

            {/* Progress */}
            {status && (
                <Card>
                    <CardHeader>
                        <CardTitle>Progress</CardTitle>
                        <span className="text-sm text-gray-500">
                            {status.progress.completed} / {status.progress.total} jobs completed
                        </span>
                    </CardHeader>
                    <div className="w-full bg-gray-200 rounded-full h-2">
                        <div
                            className="bg-blue-600 h-2 rounded-full transition-all duration-500"
                            style={{
                                width: `${(status.progress.completed / status.progress.total) * 100}%`,
                            }}
                        />
                    </div>
                </Card>
            )}

            {/* DAG Visualization */}
            {dagData && !dagLoading && (
                <Card>
                    <CardHeader>
                        <CardTitle>Workflow Progress</CardTitle>
                    </CardHeader>
                    <DagViewer data={dagData} runStatus={status} height={400} />
                </Card>
            )}

            {/* Jobs Status */}
            {status && (
                <Card>
                    <CardHeader>
                        <CardTitle>Job Executions</CardTitle>
                    </CardHeader>
                    <div className="overflow-x-auto">
                        <table className="w-full">
                            <thead>
                                <tr className="text-left text-xs text-gray-500 uppercase border-b">
                                    <th className="pb-3 font-medium">Job</th>
                                    <th className="pb-3 font-medium">Status</th>
                                    <th className="pb-3 font-medium">Attempt</th>
                                    <th className="pb-3 font-medium">Started</th>
                                    <th className="pb-3 font-medium">Duration</th>
                                    <th className="pb-3 font-medium">Error</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {status.jobs.map((job) => (
                                    <tr key={job.job_id} className="text-sm">
                                        <td className="py-3 font-medium">{job.name}</td>
                                        <td className="py-3">
                                            <Badge status={job.status} type="job">{job.status}</Badge>
                                        </td>
                                        <td className="py-3">{job.attempt || '-'}</td>
                                        <td className="py-3 text-gray-500">
                                            {formatDate(job.started_at)}
                                        </td>
                                        <td className="py-3 text-gray-500">
                                            {formatDuration(job.duration_ms)}
                                        </td>
                                        <td className="py-3 text-red-600 text-xs truncate max-w-xs">
                                            {job.error || '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>
            )}

            {/* Timeline */}
            {timeline && timeline.data.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle>Event Timeline</CardTitle>
                    </CardHeader>
                    <div className="space-y-3 max-h-96 overflow-y-auto">
                        {timeline.data.map((event) => (
                            <div
                                key={event.id}
                                className="flex items-start gap-4 p-3 bg-gray-50 rounded-lg"
                            >
                                <div className="flex-1">
                                    <p className="font-medium text-sm">{event.type}</p>
                                    <p className="text-xs text-gray-500">
                                        {formatDate(event.occurred_at)}
                                    </p>
                                </div>
                                {Object.keys(event.payload).length > 0 && (
                                    <pre className="text-xs bg-white p-2 rounded border max-w-md overflow-x-auto">
                                        {JSON.stringify(event.payload, null, 2)}
                                    </pre>
                                )}
                            </div>
                        ))}
                    </div>
                </Card>
            )}
        </div>
    );
}
