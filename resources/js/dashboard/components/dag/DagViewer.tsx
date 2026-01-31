import { useCallback, useEffect, useMemo } from 'react';
import {
    ReactFlow,
    Background,
    Controls,
    MiniMap,
    useNodesState,
    useEdgesState,
    MarkerType,
    type Node,
    type Edge,
} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import dagre from 'dagre';
import { DagNode } from './DagNode';
import type { DagData, JobStatus, RunStatus } from '../../types';

interface DagViewerProps {
    data: DagData;
    runStatus?: RunStatus;
    onNodeClick?: (nodeId: string) => void;
    height?: number;
}

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const nodeTypes = { dagNode: DagNode as any };

function getLayoutedElements(
    nodes: DagData['nodes'],
    edges: DagData['edges'],
    jobStatuses?: Map<string, RunStatus['jobs'][0]>
) {
    const g = new dagre.graphlib.Graph();
    g.setGraph({ rankdir: 'TB', nodesep: 80, ranksep: 100 });
    g.setDefaultEdgeLabel(() => ({}));

    nodes.forEach((node) => {
        g.setNode(node.id, { width: 200, height: 80 });
    });

    edges.forEach((edge) => {
        g.setEdge(edge.from, edge.to);
    });

    dagre.layout(g);

    const layoutedNodes: Node[] = nodes.map((node) => {
        const nodeWithPosition = g.node(node.id);
        const jobStatus = jobStatuses?.get(node.name);

        return {
            id: node.id,
            type: 'dagNode',
            position: {
                x: nodeWithPosition.x - 100,
                y: nodeWithPosition.y - 40,
            },
            data: {
                name: node.name,
                handler: node.handler,
                hasConditions: node.has_conditions,
                status: (jobStatus?.status || 'waiting') as JobStatus,
                duration: jobStatus?.duration_ms,
                attempt: jobStatus?.attempt,
                error: jobStatus?.error,
            },
        };
    });

    const layoutedEdges: Edge[] = edges.map((edge) => {
        const targetStatus = jobStatuses?.get(
            nodes.find(n => n.id === edge.to)?.name || ''
        );
        const isAnimated = targetStatus?.status === 'running' || targetStatus?.status === 'queued';

        return {
            id: `e-${edge.from}-${edge.to}`,
            source: edge.from,
            target: edge.to,
            markerEnd: { type: MarkerType.ArrowClosed },
            animated: isAnimated,
            style: { strokeWidth: 2 },
        };
    });

    return { nodes: layoutedNodes, edges: layoutedEdges };
}

export function DagViewer({ data, runStatus, onNodeClick, height = 500 }: DagViewerProps) {
    // Build job status map by name
    const jobStatusMap = useMemo(() => {
        if (!runStatus?.jobs) return undefined;
        const map = new Map<string, RunStatus['jobs'][0]>();
        runStatus.jobs.forEach((job) => {
            map.set(job.name, job);
        });
        return map;
    }, [runStatus]);

    const { nodes: layoutedNodes, edges: layoutedEdges } = useMemo(
        () => getLayoutedElements(data.nodes, data.edges, jobStatusMap),
        [data, jobStatusMap]
    );

    const [nodes, setNodes, onNodesChange] = useNodesState(layoutedNodes);
    const [edges, setEdges, onEdgesChange] = useEdgesState(layoutedEdges);

    useEffect(() => {
        setNodes(layoutedNodes);
        setEdges(layoutedEdges);
    }, [layoutedNodes, layoutedEdges, setNodes, setEdges]);

    const handleNodeClick = useCallback(
        (_: React.MouseEvent, node: Node) => {
            onNodeClick?.(node.id);
        },
        [onNodeClick]
    );

    return (
        <div className="border rounded-lg bg-slate-50" style={{ height }}>
            <ReactFlow
                nodes={nodes}
                edges={edges}
                nodeTypes={nodeTypes}
                onNodesChange={onNodesChange}
                onEdgesChange={onEdgesChange}
                onNodeClick={handleNodeClick}
                fitView
                attributionPosition="bottom-left"
                proOptions={{ hideAttribution: true }}
            >
                <Background />
                <Controls />
                <MiniMap
                    nodeColor={(node) => {
                        const status = node.data?.status as JobStatus;
                        switch (status) {
                            case 'completed':
                                return '#22c55e';
                            case 'running':
                                return '#3b82f6';
                            case 'failed':
                                return '#ef4444';
                            case 'skipped':
                                return '#f97316';
                            default:
                                return '#9ca3af';
                        }
                    }}
                />
            </ReactFlow>
        </div>
    );
}
