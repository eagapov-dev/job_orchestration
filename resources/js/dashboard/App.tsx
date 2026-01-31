import { Routes, Route, Navigate } from 'react-router-dom';
import Layout from './components/layout/Layout';
import DashboardPage from './pages/DashboardPage';
import WorkflowsPage from './pages/WorkflowsPage';
import WorkflowDetailPage from './pages/WorkflowDetailPage';
import { WorkflowEditorPage } from './pages/WorkflowEditorPage';
import RunsPage from './pages/RunsPage';
import RunDetailPage from './pages/RunDetailPage';
import SchedulesPage from './pages/SchedulesPage';

export default function App() {
    return (
        <Routes>
            <Route path="/" element={<Layout />}>
                <Route index element={<Navigate to="/dashboard" replace />} />
                <Route path="dashboard" element={<DashboardPage />} />
                <Route path="workflows" element={<WorkflowsPage />} />
                <Route path="workflows/new" element={<WorkflowEditorPage />} />
                <Route path="workflows/:id" element={<WorkflowDetailPage />} />
                <Route path="workflows/:id/edit" element={<WorkflowEditorPage />} />
                <Route path="runs" element={<RunsPage />} />
                <Route path="runs/:id" element={<RunDetailPage />} />
                <Route path="schedules" element={<SchedulesPage />} />
            </Route>
        </Routes>
    );
}
