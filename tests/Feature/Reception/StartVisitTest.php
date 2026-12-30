<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;

/**
 * @param  array<string, mixed>  $visitData
 */
function submitReceptionVisitForRevisitTest(object $test, array $visitData): Visit
{
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $triageRoom = Room::withoutGlobalScopes()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'name' => 'Triage',
        'type' => 'triage',
        'is_active' => true,
    ]);
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['visits.create', 'queue.send', 'queue.view'],
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);

    $test->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.visits.store', $patient), [
            'emergency' => true,
            'triage_room_id' => $triageRoom->id,
            ...$visitData,
        ])
        ->assertRedirect(route('queue.index'))
        ->assertSessionHasNoErrors();

    return Visit::withoutGlobalScopes()
        ->where('patient_id', $patient->id)
        ->firstOrFail();
}

it('stores a revisit flag when the receptionist marks the patient as revisiting', function () {
    $visit = submitReceptionVisitForRevisitTest($this, ['is_revisit' => true]);

    expect($visit->is_revisit)->toBeTrue();

    $this->get(route('queue.index'))
        ->assertInertia(fn ($page) => $page
            ->where('atTriage.0.is_revisit', true));
});

it('stores false when the receptionist omits the revisit flag', function () {
    $visit = submitReceptionVisitForRevisitTest($this, []);

    expect($visit->is_revisit)->toBeFalse();
});
