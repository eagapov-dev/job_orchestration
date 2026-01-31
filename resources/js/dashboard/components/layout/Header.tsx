import { useLocation } from 'react-router-dom';

const pageTitles: Record<string, string> = {
    '/dashboard': 'Dashboard',
    '/workflows': 'Workflows',
    '/runs': 'Workflow Runs',
    '/schedules': 'Scheduled Workflows',
};

export default function Header() {
    const location = useLocation();

    // Get title from path or extract from dynamic routes
    const getTitle = () => {
        const path = location.pathname;
        if (pageTitles[path]) {
            return pageTitles[path];
        }
        if (path.startsWith('/workflows/')) {
            return 'Workflow Details';
        }
        if (path.startsWith('/runs/')) {
            return 'Run Details';
        }
        return 'Dashboard';
    };

    return (
        <header className="bg-white border-b border-gray-200 px-6 py-4">
            <h2 className="text-2xl font-semibold text-gray-900">{getTitle()}</h2>
        </header>
    );
}
