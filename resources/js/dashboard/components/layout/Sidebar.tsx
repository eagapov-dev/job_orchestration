import { NavLink } from 'react-router-dom';
import {
    HomeIcon,
    CubeIcon,
    PlayIcon,
    ClockIcon,
    ChartBarIcon,
} from '@heroicons/react/24/outline';
import { cn } from '../../utils/cn';

const navigation = [
    { name: 'Dashboard', href: '/dashboard', icon: HomeIcon },
    { name: 'Workflows', href: '/workflows', icon: CubeIcon },
    { name: 'Runs', href: '/runs', icon: PlayIcon },
    { name: 'Schedules', href: '/schedules', icon: ClockIcon },
    { name: 'Horizon', href: '/horizon', icon: ChartBarIcon, external: true },
];

export default function Sidebar() {
    return (
        <div className="w-64 bg-gray-900 text-white flex flex-col">
            <div className="p-4 border-b border-gray-800">
                <h1 className="text-xl font-bold">Workflow Orchestrator</h1>
            </div>
            <nav className="flex-1 p-4 space-y-1">
                {navigation.map((item) => (
                    item.external ? (
                        <a
                            key={item.name}
                            href={item.href}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={cn(
                                'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium',
                                'text-gray-300 hover:text-white hover:bg-gray-800'
                            )}
                        >
                            <item.icon className="h-5 w-5" />
                            {item.name}
                        </a>
                    ) : (
                        <NavLink
                            key={item.name}
                            to={item.href}
                            className={({ isActive }) =>
                                cn(
                                    'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors',
                                    isActive
                                        ? 'bg-blue-600 text-white'
                                        : 'text-gray-300 hover:text-white hover:bg-gray-800'
                                )
                            }
                        >
                            <item.icon className="h-5 w-5" />
                            {item.name}
                        </NavLink>
                    )
                ))}
            </nav>
            <div className="p-4 border-t border-gray-800">
                <div className="text-xs text-gray-500">
                    Powered by Laravel + React
                </div>
            </div>
        </div>
    );
}
