import { Head } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { security } from '@/routes/reports';

type AuditEvent = {
    id: string;
    event: string;
    user: string | null;
    ip: string | null;
    at: string | null;
    username: string | null;
    username_hash: string | null;
    branch_code: string | null;
    reason: string | null;
};

type Props = {
    failedLogins: AuditEvent[];
    auditEvents: AuditEvent[];
};

function EventTable({
    title,
    events,
    showAttempt = false,
}: {
    title: string;
    events: AuditEvent[];
    showAttempt?: boolean;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent className="overflow-x-auto">
                {events.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Nothing recorded yet.
                    </p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b">
                                <th className="p-2">Time</th>
                                <th className="p-2">Event</th>
                                <th className="p-2">User</th>
                                {showAttempt && (
                                    <>
                                        <th className="p-2">Typed username</th>
                                        <th className="p-2">Branch code</th>
                                        <th className="p-2">Reason</th>
                                    </>
                                )}
                                <th className="p-2">IP address</th>
                            </tr>
                        </thead>
                        <tbody>
                            {events.map((event) => (
                                <tr key={event.id} className="border-b">
                                    <td className="p-2 whitespace-nowrap">
                                        {event.at
                                            ? new Date(
                                                  event.at,
                                              ).toLocaleString()
                                            : '—'}
                                    </td>
                                    <td className="p-2">{event.event}</td>
                                    <td className="p-2">{event.user ?? '—'}</td>
                                    {showAttempt && (
                                        <>
                                            <td className="p-2 break-all">
                                                {event.username ?? '—'}
                                                {event.username_hash && (
                                                    <div className="text-xs text-muted-foreground">
                                                        Hash:{' '}
                                                        {event.username_hash}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="p-2">
                                                {event.branch_code ?? '—'}
                                            </td>
                                            <td className="p-2">
                                                {event.reason?.replaceAll(
                                                    '_',
                                                    ' ',
                                                ) ?? '—'}
                                            </td>
                                        </>
                                    )}
                                    <td className="p-2">{event.ip ?? '—'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </CardContent>
        </Card>
    );
}

export default function SecurityReport({ failedLogins, auditEvents }: Props) {
    return (
        <>
            <Head title="Security report" />

            <div className="grid gap-6 p-4">
                <EventTable
                    title="Recent failed logins"
                    events={failedLogins}
                    showAttempt
                />
                <EventTable title="Recent audit events" events={auditEvents} />
            </div>
        </>
    );
}

SecurityReport.layout = {
    breadcrumbs: [{ title: 'Security report', href: security() }],
};
