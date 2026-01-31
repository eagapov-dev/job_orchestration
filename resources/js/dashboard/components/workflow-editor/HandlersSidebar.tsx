import { useState, useMemo } from 'react';
import { MagnifyingGlassIcon, CubeIcon } from '@heroicons/react/24/outline';
import { useHandlers } from '../../hooks/useHandlers';
import { Spinner } from '../common/Spinner';
import type { JobHandler } from '../../types';

interface HandlersSidebarProps {
    onDragStart: (handler: JobHandler) => void;
}

export function HandlersSidebar({ onDragStart }: HandlersSidebarProps) {
    const { data: handlers, isLoading } = useHandlers();
    const [search, setSearch] = useState('');

    const groupedHandlers = useMemo(() => {
        if (!handlers) return {};

        const filtered = handlers.filter(
            (h) =>
                h.name.toLowerCase().includes(search.toLowerCase()) ||
                h.category?.toLowerCase().includes(search.toLowerCase())
        );

        return filtered.reduce(
            (acc, handler) => {
                const category = handler.category || 'Other';
                if (!acc[category]) {
                    acc[category] = [];
                }
                acc[category].push(handler);
                return acc;
            },
            {} as Record<string, JobHandler[]>
        );
    }, [handlers, search]);

    const handleDragStart = (
        e: React.DragEvent<HTMLDivElement>,
        handler: JobHandler
    ) => {
        e.dataTransfer.setData(
            'application/reactflow',
            JSON.stringify({
                handler: handler.class,
                handlerName: handler.name,
                defaultQueue: handler.default_queue,
                defaultTimeout: handler.default_timeout,
            })
        );
        e.dataTransfer.effectAllowed = 'move';
        onDragStart(handler);
    };

    if (isLoading) {
        return (
            <div className="w-64 bg-gray-50 border-r p-4 flex items-center justify-center">
                <Spinner />
            </div>
        );
    }

    return (
        <div className="w-64 bg-gray-50 border-r flex flex-col">
            <div className="p-3 border-b bg-white">
                <div className="relative">
                    <MagnifyingGlassIcon className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input
                        type="text"
                        placeholder="Search handlers..."
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="w-full pl-9 pr-3 py-2 text-sm border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>
            </div>

            <div className="flex-1 overflow-y-auto p-3">
                <p className="text-xs text-gray-500 mb-3">
                    Drag handlers to the canvas to add jobs
                </p>

                {Object.entries(groupedHandlers).map(([category, categoryHandlers]) => (
                    <div key={category} className="mb-4">
                        <h3 className="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">
                            {category}
                        </h3>
                        <div className="space-y-1">
                            {categoryHandlers.map((handler) => (
                                <div
                                    key={handler.class}
                                    draggable
                                    onDragStart={(e) => handleDragStart(e, handler)}
                                    className="flex items-center gap-2 p-2 bg-white border rounded-md cursor-grab hover:border-blue-400 hover:shadow-sm transition-all active:cursor-grabbing"
                                >
                                    <CubeIcon className="h-4 w-4 text-blue-600 flex-shrink-0" />
                                    <div className="min-w-0 flex-1">
                                        <div className="text-sm font-medium text-gray-900 truncate">
                                            {handler.name}
                                        </div>
                                        {handler.description && (
                                            <div className="text-xs text-gray-500 truncate">
                                                {handler.description}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}

                {Object.keys(groupedHandlers).length === 0 && (
                    <p className="text-sm text-gray-500 text-center py-4">
                        No handlers found
                    </p>
                )}
            </div>
        </div>
    );
}
