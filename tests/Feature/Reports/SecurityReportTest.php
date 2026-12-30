<?php

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function reportUser(array $permissions, ?string $roleName = null): User
{
    $role = Role::factory()->create([
        ...($roleName ? ['name' => $roleName] : []),
        'facility_id' => Facility::factory()->create()->id,
        'permissions' => $permissions,
    ]);

    return User::factory()->create(['facility_id' => $role->facility_id, 'role_id' => $role->id]);
}

test('the security report is forbidden without reports.view', function () {
    $this->actingAs(reportUser([]))
        ->get(route('reports.security'))
        ->assertForbidden();
});

test('the security report lists only this facility events, newest first', function () {
    $user = reportUser(['reports.view']);
    $own = ['facility_id' => $user->facility_id, 'user_id' => $user->id];

    AuditLog::factory()->create([...$own, 'event' => 'login.failed', 'created_at' => now()->subHour()]);
    AuditLog::factory()->create([...$own, 'event' => 'auth.login']);
    AuditLog::factory()->create(['event' => 'login.failed']);

    $this->actingAs($user)
        ->get(route('reports.security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/security')
            ->where('auth.canViewSecurityReports', true)
            ->has('failedLogins', 1)
            ->has('auditEvents', 2)
            ->where('auditEvents.0.event', 'auth.login')
            ->where('auditEvents.1.user', $user->name));
});

test('the security report returns the masked username and correlation hash', function () {
    $user = reportUser(['reports.view']);

    AuditLog::factory()->create([
        'facility_id' => $user->facility_id,
        'event' => 'login.failed',
        'metadata' => [
            'username_hash' => '6382b3cc881412b7',
            'username_masked' => 'no***',
            'reason' => 'unknown_user',
        ],
    ]);

    $this->actingAs($user)
        ->get(route('reports.security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('failedLogins.0.username', 'no***')
            ->where('failedLogins.0.username_hash', '6382b3cc881412b7'));
});

test('an administrator can open the security report', function () {
    $this->actingAs(reportUser([], Role::ADMIN))->get(route('reports.security'))->assertOk();
});
