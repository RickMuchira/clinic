<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;

function patientRegistrationUser(Facility $facility): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['patients.view', 'patients.create'],
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

it('registers a patient with the next facility patient number and records an audit event', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = patientRegistrationUser($facility);
    Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_number' => 'P-0000000042',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.store'), [
            'name' => 'Amira Deng',
            'sex' => 'female',
            'national_id' => 'SS-123',
            'date_of_birth' => '2000-01-15',
            'age_years' => null,
            'age_estimated' => false,
            'phone' => '0920000000',
            'address' => 'Juba',
        ])
        ->assertRedirect();

    $patient = Patient::withoutGlobalScopes()
        ->where('facility_id', $facility->id)
        ->where('national_id', 'SS-123')
        ->firstOrFail();

    expect($patient->patient_number)->toBe('P-0000000043')
        ->and($patient->name)->toBe('Amira Deng')
        ->and($patient->branch_id)->toBe($branch->id);

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'patients.registered',
        'subject_id' => $patient->id,
    ]);
});

it('returns duplicate candidates without creating a patient', function (array $payload) {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = patientRegistrationUser($facility);
    $existing = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'name' => 'Existing Patient',
        'national_id' => 'SS-456',
        'phone' => '0921111111',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->from(route('patients.index'))
        ->post(route('patients.store'), [
            ...$payload,
            'sex' => 'male',
            'age_years' => 30,
        ])
        ->assertRedirect(route('patients.index'))
        ->assertSessionHas('inertia.flash_data.duplicateCandidates', [[
            'id' => $existing->id,
            'name' => 'Existing Patient',
            'phone' => '0921111111',
            'national_id' => 'SS-456',
            'patient_number' => $existing->patient_number,
        ]]);

    $this->assertDatabaseCount('patients', 1);
    $this->assertDatabaseMissing('audit_logs', ['event' => 'patients.registered']);
    $this->assertDatabaseMissing('audit_logs', ['event' => 'patient.duplicate_overridden']);
})->with([
    'same national identifier' => [['name' => 'Different Name', 'national_id' => 'SS-456', 'phone' => '0922222222']],
    'same name and phone' => [['name' => 'existing patient', 'phone' => '0921111111']],
]);

it('creates the patient and records the override when forced', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = patientRegistrationUser($facility);
    $existing = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'national_id' => 'SS-456',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.store'), [
            'name' => 'Different Name',
            'national_id' => 'SS-456',
            'sex' => 'male',
            'age_years' => 30,
            'force_create' => '1',
        ])
        ->assertRedirect();

    $patient = Patient::withoutGlobalScopes()->where('name', 'Different Name')->firstOrFail();
    $audit = AuditLog::query()->where('event', 'patient.duplicate_overridden')->sole();

    expect($audit->user_id)->toBe($user->id)
        ->and($audit->subject_id)->toBe($patient->id)
        ->and($audit->metadata)->toBe(['candidate_ids' => [$existing->id]]);
});

it('creates a patient with no duplicate and records no override', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = patientRegistrationUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.store'), [
            'name' => 'New Person',
            'national_id' => 'SS-789',
            'sex' => 'female',
            'age_years' => 30,
        ])
        ->assertRedirect()
        ->assertSessionMissing('inertia.flash_data.duplicateCandidates');

    $this->assertDatabaseCount('patients', 1);
    $this->assertDatabaseMissing('audit_logs', ['event' => 'patient.duplicate_overridden']);
});

it('rejects a branch belonging to another facility', function () {
    $facility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    $user = patientRegistrationUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $otherBranch->id])
        ->post(route('patients.store'), [
            'name' => 'Cross Facility Patient',
            'sex' => 'male',
            'age_years' => 30,
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('patients', 0);
});
