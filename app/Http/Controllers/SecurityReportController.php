<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SecurityReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('reports.view');
        $facilityId = $request->user()->facility_id;

        // Attempts with an unknown facility code belong to no facility, so no facility sees them.
        $recent = fn (?string $event = null) => AuditLog::query()
            ->where('facility_id', $facilityId)
            ->when($event, fn ($query) => $query->where('event', $event))
            ->with('actor:id,name')
            ->latest()
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'user' => data_get($log, 'actor.name'),
                'ip' => $log->ip_address,
                'at' => $log->created_at?->toIso8601String(),
                'username' => data_get($log, 'metadata.username') ?? data_get($log, 'metadata.username_masked'),
                'username_hash' => data_get($log, 'metadata.username_hash'),
                'branch_code' => data_get($log, 'metadata.branch_code'),
                'reason' => data_get($log, 'metadata.reason'),
            ]);

        return Inertia::render('reports/security', [
            'failedLogins' => $recent('login.failed'),
            'auditEvents' => $recent(),
        ]);
    }
}
