import {
    ArrowPathIcon,
    CheckCircleIcon,
    ArrowDownTrayIcon,
} from '@heroicons/react/24/outline';
import { Button } from '../common/Button';

interface EditorToolbarProps {
    workflowName: string;
    workflowDescription: string;
    onNameChange: (name: string) => void;
    onDescriptionChange: (description: string) => void;
    onAutoLayout: () => void;
    onValidate: () => void;
    onSave: () => void;
    isSaving: boolean;
    isValid: boolean;
    hasChanges: boolean;
    mode: 'create' | 'edit';
}

export function EditorToolbar({
    workflowName,
    workflowDescription,
    onNameChange,
    onDescriptionChange,
    onAutoLayout,
    onValidate,
    onSave,
    isSaving,
    isValid,
    hasChanges,
    mode,
}: EditorToolbarProps) {
    return (
        <div className="bg-white border-b px-4 py-3">
            <div className="flex items-center gap-4">
                {/* Workflow Name & Description */}
                <div className="flex-1 flex items-center gap-3">
                    <input
                        type="text"
                        placeholder="Workflow Name"
                        value={workflowName}
                        onChange={(e) => onNameChange(e.target.value)}
                        className="text-lg font-semibold px-3 py-1 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 w-64"
                    />
                    <input
                        type="text"
                        placeholder="Description (optional)"
                        value={workflowDescription}
                        onChange={(e) => onDescriptionChange(e.target.value)}
                        className="text-sm text-gray-600 px-3 py-1 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 flex-1 max-w-md"
                    />
                </div>

                {/* Actions */}
                <div className="flex items-center gap-2">
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={onAutoLayout}
                        title="Auto-layout nodes"
                    >
                        <ArrowPathIcon className="h-4 w-4 mr-1" />
                        Layout
                    </Button>

                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={onValidate}
                        title="Validate workflow"
                    >
                        <CheckCircleIcon className="h-4 w-4 mr-1" />
                        Validate
                    </Button>

                    <div className="w-px h-6 bg-gray-300" />

                    <Button
                        variant="primary"
                        size="sm"
                        onClick={onSave}
                        disabled={!isValid || isSaving || !workflowName.trim()}
                        loading={isSaving}
                    >
                        <ArrowDownTrayIcon className="h-4 w-4 mr-1" />
                        {mode === 'create' ? 'Create Workflow' : 'Save Changes'}
                    </Button>
                </div>
            </div>

            {/* Validation Status */}
            {!isValid && hasChanges && (
                <div className="mt-2 text-sm text-amber-600">
                    Click "Validate" to check for errors before saving
                </div>
            )}
        </div>
    );
}
