<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RecordAuditEvent
{
    /**
     * The actor is null only when nobody can be identified, such as a failed login.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        ?User $actor,
        string $event,
        Request $request,
        ?Model $subject = null,
        array $metadata = [],
        ?Facility $facility = null,
    ): AuditLog {
        if (
            $subject !== null &&
            $subject->getAttribute('facility_id') !== $actor?->facility_id
        ) {
            throw new AuthorizationException;
        }

        return AuditLog::create([
            'facility_id' => $actor->facility_id ?? $facility?->getKey(),
            'user_id' => $actor?->getKey(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
