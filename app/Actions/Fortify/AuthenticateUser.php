<?php

namespace App\Actions\Fortify;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticateUser
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function __invoke(Request $request): ?User
    {
        $validated = $request->validate([
            'facility_code' => ['required', 'string', 'max:64'],
            'branch_code' => ['required', 'string', 'max:64'],
        ]);

        $facility = Facility::query()
            ->where('code', Str::of($validated['facility_code'])->trim()->upper()->toString())
            ->first();

        if ($facility === null) {
            $this->recordFailure($request, 'unknown_facility');

            return null;
        }

        $branch = Branch::withoutGlobalScope('facility')
            ->where('facility_id', $facility->getKey())
            ->where('code', Str::of($validated['branch_code'])->trim()->upper()->toString())
            ->first();

        if ($branch === null) {
            $this->recordFailure($request, 'unknown_branch', $facility);

            return null;
        }

        $user = User::query()
            ->where('facility_id', $facility->getKey())
            ->where('username', Str::lower($request->string('username')->trim()->toString()))
            ->where('is_active', true)
            ->first();

        if ($user === null) {
            $this->recordFailure($request, 'unknown_user', $facility);

            return null;
        }

        if (! Hash::check($request->string('password')->toString(), $user->password)) {
            $this->recordFailure($request, 'bad_password', $facility, $user);

            return null;
        }

        // Said only after the password is correct, so it reveals nothing to a stranger.
        if (! $user->canAccessBranch($branch->getKey())) {
            $this->recordFailure($request, 'branch_access_denied', $facility, $user);

            throw ValidationException::withMessages([
                'branch_code' => 'You do not have access to this branch. Ask an administrator.',
            ]);
        }

        $request->session()->put([
            'facility_id' => $facility->getKey(),
            'branch_id' => $branch->getKey(),
        ]);

        $this->recordAuditEvent->handle($user, 'auth.login', $request);

        return $user;
    }

    private function recordFailure(Request $request, string $reason, ?Facility $facility = null, ?User $user = null): void
    {
        // Only these fields are copied from the request, so the password is never stored.
        $attempted = fn (string $field): string => Str::limit($request->string($field)->trim()->toString(), 64, '');
        $metadata = [
            'facility_code' => $attempted('facility_code'),
            'branch_code' => $attempted('branch_code'),
        ];

        if ($user !== null) {
            $metadata['username'] = $attempted('username');
        } else {
            $username = trim($request->string('username')->toString());
            $metadata['username_hash'] = substr(hash('sha256', strtolower($username)), 0, 16);
            $metadata['username_masked'] = Str::substr($username, 0, 2).'***';
        }

        $metadata['reason'] = $reason;

        $this->recordAuditEvent->handle($user, 'login.failed', $request, metadata: $metadata, facility: $facility);
    }
}
