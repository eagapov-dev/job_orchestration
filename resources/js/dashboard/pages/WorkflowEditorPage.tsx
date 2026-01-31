import { useParams, useNavigate } from 'react-router-dom';
import { WorkflowEditor } from '../components/workflow-editor/WorkflowEditor';
import {
    useWorkflow,
    useCreateWorkflow,
    useUpdateWorkflow,
} from '../hooks/useWorkflows';
import { PageSpinner } from '../components/common/Spinner';
import type { CreateWorkflowPayload } from '../types';

export function WorkflowEditorPage() {
    const { id } = useParams<{ id: string }>();
    const navigate = useNavigate();
    const isEditing = !!id;

    const { data: workflowData, isLoading } = useWorkflow(id || '');
    const createMutation = useCreateWorkflow();
    const updateMutation = useUpdateWorkflow();

    const handleSave = async (payload: CreateWorkflowPayload) => {
        try {
            if (isEditing && id) {
                await updateMutation.mutateAsync({ id, payload });
                alert('Workflow updated successfully!');
            } else {
                const result = await createMutation.mutateAsync(payload);
                alert('Workflow created successfully!');
                navigate(`/workflows/${result.data.id}`);
            }
        } catch (error: unknown) {
            const message =
                error instanceof Error
                    ? error.message
                    : (error as { response?: { data?: { error?: string } } })?.response
                          ?.data?.error || 'An error occurred';
            alert('Error: ' + message);
        }
    };

    if (isEditing && isLoading) {
        return <PageSpinner />;
    }

    return (
        <div className="h-[calc(100vh-4rem)]">
            <WorkflowEditor
                workflow={workflowData?.data}
                onSave={handleSave}
                isSaving={createMutation.isPending || updateMutation.isPending}
            />
        </div>
    );
}
