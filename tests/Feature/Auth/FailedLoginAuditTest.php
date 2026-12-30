<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;

beforeEach(function () {
    $this->facility = Facility::factory()->create(['code' => 'FAC-001']);
    Branch::factory()->create(['facility_id' => $this->facility->id, 'code' => 'BR-001']);
    $role = Role::factory()->create(['facility_id' => $this->facility->id]);
    $this->user = User::factory()->create([
        'facility_id' => $this->facility->id,
        'role_id' => $role->id,
        'username' => 'nurse.one',
        'all_branches' => false,
    ]);
});

test('a failed login is audited with its reason and IP, never the password', function (
    array $attempt,
    string $reason,
    bool $knownFacility,
    bool $knownUser,
) {
    $credentials = [
        'facility_code' => 'FAC-001',
        'branch_code' => 'BR-001',
        'username' => 'nurse.one',
        'all_branches' => false,
        'password' => 'password',
        ...$attempt,
    ];

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withHeader('User-Agent', 'AuditTest')
        ->post(route('login.store'), $credentials)
        ->assertSessionHasErrors();

    $this->assertGuest();

    $log = AuditLog::withoutGlobalScope('facility')->sole();
    $expectedMetadata = [
        'facility_code' => $credentials['facility_code'],
        'branch_code' => $credentials['branch_code'],
    ];

    if ($knownUser) {
        $expectedMetadata['username'] = $credentials['username'];
    } else {
        $expectedMetadata['username_hash'] = substr(hash('sha256', strtolower(trim($credentials['username']))), 0, 16);
        $expectedMetadata['username_masked'] = substr(trim($credentials['username']), 0, 2).'***';
    }

    $expectedMetadata['reason'] = $reason;
    $attributesJson = json_encode($log->getAttributes());

    expect($log->event)->toBe('login.failed')
        ->and($log->ip_address)->toBe('203.0.113.7')
        ->and($log->user_agent)->toBe('AuditTest')
        ->and($log->facility_id)->toBe($knownFacility ? $this->facility->id : null)
        ->and($log->user_id)->toBe($knownUser ? $this->user->id : null)
        ->and($log->metadata)->toEqual($expectedMetadata)
        ->and($attributesJson)->not->toContain($credentials['password']);

    if ($knownUser) {
        expect($attributesJson)->toContain($credentials['username']);
    } else {
        expect($attributesJson)
            ->not->toContain($credentials['username'])
            ->toContain($expectedMetadata['username_hash'])
            ->toContain($expectedMetadata['username_masked']);
    }
})->with([
    'unknown facility' => [['facility_code' => 'NOPE', 'password' => 'secret-attempt'], 'unknown_facility', false, false],
    'unknown branch' => [['branch_code' => 'NOPE', 'password' => 'secret-attempt'], 'unknown_branch', true, false],
    'unknown user' => [['username' => 'nobody', 'password' => 'secret-attempt'], 'unknown_user', true, false],
    'bad password' => [['password' => 'secret-attempt'], 'bad_password', true, true],
    // The factory user has no branch assigned, so a correct password is still refused.
    'no branch access' => [[], 'branch_access_denied', true, true],
]);
