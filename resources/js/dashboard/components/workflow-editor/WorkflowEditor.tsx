import { useCallback, useState, useRef } from 'react';
import {
    ReactFlow,
    Background,
    Controls,
    MiniMap,
    useNodesState,
    useEdgesState,
    addEdge,
    MarkerType,
    type Node,
    type Edge,
    type Connection,
    type OnConnect,
} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import dagre from 'dagre';

import { HandlersSidebar } from './HandlersSidebar';
import { NodePropertiesPanel } from './NodePropertiesPanel';
import { EditorToolbar } from './EditorToolbar';
import { EditableDagNode } from '../dag/EditableDagNode';
import type { EditorNodeData, CreateWorkflowPayload, Workflow } from '../../types';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const nodeTypes = { editorNode: EditableDagNode as any };

interface WorkflowEditorProps {
    workflow?: Workflow;
    onSave: (payload: CreateWorkflowPayload) => void;
    isSaving: boolean;
}

function generateId() {
    return `node-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
}

function applyDagreLayout(nodes: Node[], edges: Edge[]): Node[] {
    if (nodes.length === 0) return nodes;

    const g = new dagre.graphlib.Graph();
    g.setGraph({ rankdir: 'TB', nodesep: 80, ranksep: 100 });
    g.setDefaultEdgeLabel(() => ({}));

    nodes.forEach((node) => {
        g.setNode(node.id, { width: 200, height: 100 });
    });

    edges.forEach((edge) => {
        g.setEdge(edge.source, edge.target);
    });

    dagre.layout(g);

    return nodes.map((node) => {
        const nodeWithPosition = g.node(node.id);
        return {
            ...node,
            position: {
                x: nodeWithPosition.x - 100,
                y: nodeWithPosition.y - 50,
            },
        };
    });
}

function workflowToEditorState(workflow: Workflow): {
    nodes: Node[];
    edges: Edge[];
} {
    if (!workflow.jobs || workflow.jobs.length === 0) {
        return { nodes: [], edges: [] };
    }

    const nodes: Node[] = workflow.jobs.map((job) => ({
        id: job.id,
        type: 'editorNode',
        position: { x: 0, y: 0 },
        data: {
            name: job.name,
            handler: job.handler,
            handlerName: job.handler.split('\\').pop() || job.handler,
            config: job.config || {},
            conditions: job.conditions || [],
            priority: job.priority,
            timeout: job.timeout,
            maxRetries: job.max_retries,
            retryStrategy: job.retry_strategy as EditorNodeData['retryStrategy'],
            retryDelay: job.retry_delay,
        } satisfies EditorNodeData,
    }));

    const edges: Edge[] = [];
    const jobIdByName = new Map(workflow.jobs.map((j) => [j.name, j.id]));

    workflow.jobs.forEach((job) => {
        (job.dependencies || []).forEach((dep) => {
            const sourceId = jobIdByName.get(dep);
            if (sourceId) {
                edges.push({
                    id: `e-${sourceId}-${job.id}`,
                    source: sourceId,
                    target: job.id,
                    markerEnd: { type: MarkerType.ArrowClosed },
                    style: { strokeWidth: 2 },
                });
            }
        });
    });

    const layoutedNodes = applyDagreLayout(nodes, edges);
    return { nodes: layoutedNodes, edges };
}

export function WorkflowEditor({ workflow, onSave, isSaving }: WorkflowEditorProps) {
    const reactFlowWrapper = useRef<HTMLDivElement>(null);

    // Initialize state from workflow if editing
    const initialState = workflow
        ? workflowToEditorState(workflow)
        : { nodes: [], edges: [] };

    const [nodes, setNodes, onNodesChange] = useNodesState(initialState.nodes);
    const [edges, setEdges, onEdgesChange] = useEdgesState(initialState.edges);
    const [selectedNodeId, setSelectedNodeId] = useState<string | null>(null);
    const [workflowName, setWorkflowName] = useState(workflow?.name || '');
    const [workflowDescription, setWorkflowDescription] = useState(
        workflow?.description || ''
    );
    const [isValid, setIsValid] = useState(false);

    const selectedNode = selectedNodeId
        ? (nodes.find((n) => n.id === selectedNodeId)?.data as EditorNodeData | undefined) ?? null
        : null;

    // Handle drag from sidebar
    const onDragOver = useCallback((event: React.DragEvent) => {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
    }, []);

    const onDrop = useCallback(
        (event: React.DragEvent) => {
            event.preventDefault();

            const dataStr = event.dataTransfer.getData('application/reactflow');
            if (!dataStr) return;

            const { handler, handlerName, defaultTimeout } = JSON.parse(dataStr);

            const reactFlowBounds = reactFlowWrapper.current?.getBoundingClientRect();
            if (!reactFlowBounds) return;

            const position = {
                x: event.clientX - reactFlowBounds.left - 100,
                y: event.clientY - reactFlowBounds.top - 50,
            };

            const newNode: Node = {
                id: generateId(),
                type: 'editorNode',
                position,
                data: {
                    name: handlerName,
                    handler,
                    handlerName,
                    config: {},
                    conditions: [],
                    priority: 0,
                    timeout: defaultTimeout || 300,
                    maxRetries: 3,
                    retryStrategy: 'exponential',
                    retryDelay: 60,
                } satisfies EditorNodeData,
            };

            setNodes((nds) => nds.concat(newNode));
            setIsValid(false);
        },
        [setNodes]
    );

    // Handle edge connection
    const onConnect: OnConnect = useCallback(
        (params: Connection) => {
            // Prevent self-connections
            if (params.source === params.target) return;

            // Prevent duplicate edges
            const existingEdge = edges.find(
                (e) => e.source === params.source && e.target === params.target
            );
            if (existingEdge) return;

            setEdges((eds) =>
                addEdge(
                    {
                        ...params,
                        markerEnd: { type: MarkerType.ArrowClosed },
                        style: { strokeWidth: 2 },
                    },
                    eds
                )
            );
            setIsValid(false);
        },
        [edges, setEdges]
    );

    // Handle node selection
    const handleNodeSelect = useCallback((nodeId: string) => {
        setSelectedNodeId(nodeId);
    }, []);

    // Update nodes with selection state
    const nodesWithSelection = nodes.map((node) => ({
        ...node,
        data: {
            ...node.data,
            selected: node.id === selectedNodeId,
            onSelect: handleNodeSelect,
        },
    }));

    // Handle node data change
    const handleNodeChange = useCallback(
        (nodeId: string, data: Partial<EditorNodeData>) => {
            setNodes((nds) =>
                nds.map((node) =>
                    node.id === nodeId
                        ? { ...node, data: { ...node.data, ...data } }
                        : node
                )
            );
            setIsValid(false);
        },
        [setNodes]
    );

    // Handle node delete
    const handleNodeDelete = useCallback(
        (nodeId: string) => {
            setNodes((nds) => nds.filter((n) => n.id !== nodeId));
            setEdges((eds) =>
                eds.filter((e) => e.source !== nodeId && e.target !== nodeId)
            );
            if (selectedNodeId === nodeId) {
                setSelectedNodeId(null);
            }
            setIsValid(false);
        },
        [selectedNodeId, setNodes, setEdges]
    );

    // Auto-layout
    const handleAutoLayout = useCallback(() => {
        const layoutedNodes = applyDagreLayout(nodes, edges);
        setNodes(layoutedNodes);
    }, [nodes, edges, setNodes]);

    // Validate workflow
    const handleValidate = useCallback(() => {
        const errors: string[] = [];

        // Check name
        if (!workflowName.trim()) {
            errors.push('Workflow name is required');
        }

        // Check nodes
        if (nodes.length === 0) {
            errors.push('Workflow must have at least one job');
        }

        // Check for unique names
        const names = nodes.map((n) => (n.data as unknown as EditorNodeData).name);
        const duplicates = names.filter((name, i) => names.indexOf(name) !== i);
        if (duplicates.length > 0) {
            errors.push(`Duplicate job names: ${duplicates.join(', ')}`);
        }

        // Check for cycles
        const hasCycle = detectCycle(nodes, edges);
        if (hasCycle) {
            errors.push('Workflow contains circular dependencies');
        }

        setIsValid(errors.length === 0);

        if (errors.length > 0) {
            alert('Validation errors:\n\n' + errors.join('\n'));
        } else {
            alert('Workflow is valid!');
        }
    }, [workflowName, nodes, edges]);

    // Save workflow
    const handleSave = useCallback(() => {
        // Build dependencies from edges
        const dependenciesMap = new Map<string, string[]>();
        nodes.forEach((n) => dependenciesMap.set(n.id, []));

        edges.forEach((edge) => {
            const sourceName = (
                nodes.find((n) => n.id === edge.source)?.data as unknown as EditorNodeData | undefined
            )?.name;
            if (sourceName) {
                const deps = dependenciesMap.get(edge.target) || [];
                deps.push(sourceName);
                dependenciesMap.set(edge.target, deps);
            }
        });

        const payload: CreateWorkflowPayload = {
            name: workflowName,
            description: workflowDescription || undefined,
            jobs: nodes.map((node) => {
                const data = node.data as unknown as EditorNodeData;
                return {
                    name: data.name,
                    handler: data.handler,
                    dependencies: dependenciesMap.get(node.id) || [],
                    conditions: data.conditions,
                    config: data.config,
                    priority: data.priority,
                    timeout: data.timeout,
                    max_retries: data.maxRetries,
                    retry_strategy: data.retryStrategy,
                    retry_delay: data.retryDelay,
                };
            }),
        };

        onSave(payload);
    }, [workflowName, workflowDescription, nodes, edges, onSave]);

    return (
        <div className="h-full flex flex-col">
            <EditorToolbar
                workflowName={workflowName}
                workflowDescription={workflowDescription}
                onNameChange={setWorkflowName}
                onDescriptionChange={setWorkflowDescription}
                onAutoLayout={handleAutoLayout}
                onValidate={handleValidate}
                onSave={handleSave}
                isSaving={isSaving}
                isValid={isValid}
                hasChanges={nodes.length > 0}
                mode={workflow ? 'edit' : 'create'}
            />

            <div className="flex-1 flex overflow-hidden">
                <HandlersSidebar onDragStart={() => {}} />

                <div className="flex-1" ref={reactFlowWrapper}>
                    <ReactFlow
                        nodes={nodesWithSelection}
                        edges={edges}
                        nodeTypes={nodeTypes}
                        onNodesChange={onNodesChange}
                        onEdgesChange={onEdgesChange}
                        onConnect={onConnect}
                        onDragOver={onDragOver}
                        onDrop={onDrop}
                        onNodeClick={(_, node) => handleNodeSelect(node.id)}
                        onPaneClick={() => setSelectedNodeId(null)}
                        fitView
                        proOptions={{ hideAttribution: true }}
                        deleteKeyCode={['Backspace', 'Delete']}
                    >
                        <Background />
                        <Controls />
                        <MiniMap />
                    </ReactFlow>
                </div>

                <NodePropertiesPanel
                    node={selectedNode}
                    nodeId={selectedNodeId}
                    onChange={handleNodeChange}
                    onDelete={handleNodeDelete}
                />
            </div>
        </div>
    );
}

// Helper to detect cycles using DFS
function detectCycle(nodes: Node[], edges: Edge[]): boolean {
    const adjList = new Map<string, string[]>();
    nodes.forEach((n) => adjList.set(n.id, []));
    edges.forEach((e) => adjList.get(e.source)?.push(e.target));

    const visited = new Set<string>();
    const recStack = new Set<string>();

    function dfs(nodeId: string): boolean {
        visited.add(nodeId);
        recStack.add(nodeId);

        for (const neighbor of adjList.get(nodeId) || []) {
            if (!visited.has(neighbor)) {
                if (dfs(neighbor)) return true;
            } else if (recStack.has(neighbor)) {
                return true;
            }
        }

        recStack.delete(nodeId);
        return false;
    }

    for (const node of nodes) {
        if (!visited.has(node.id)) {
            if (dfs(node.id)) return true;
        }
    }

    return false;
}
