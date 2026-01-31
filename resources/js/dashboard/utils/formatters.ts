import { format, formatDistanceToNow, parseISO } from 'date-fns';

export function formatDate(date: string | null | undefined): string {
    if (!date) return '-';
    return format(parseISO(date), 'MMM d, yyyy HH:mm:ss');
}

export function formatRelativeTime(date: string | null | undefined): string {
    if (!date) return '-';
    return formatDistanceToNow(parseISO(date), { addSuffix: true });
}

export function formatDuration(ms: number | null | undefined): string {
    if (!ms) return '-';

    if (ms < 1000) {
        return `${ms}ms`;
    }

    const seconds = Math.floor(ms / 1000);
    if (seconds < 60) {
        return `${seconds}s`;
    }

    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;
    if (minutes < 60) {
        return `${minutes}m ${remainingSeconds}s`;
    }

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;
    return `${hours}h ${remainingMinutes}m`;
}

export function formatStatus(status: string): string {
    return status.charAt(0).toUpperCase() + status.slice(1).replace(/_/g, ' ');
}
