<?php

use App\Models\Branch;
use App\Models\Consultation;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;

beforeEach(function () {
    $this->facility = Facility::factory()->create();
    $this->branch = Branch::factory()->create(['facility_id' => $this->facility->id]);
    $this->patient = Patient::factory()->create([
        'facility_id' => $this->facility->id,
        'branch_id' => $this->branch->id,
    ]);
    $this->pastVisit = Visit::factory()->create([
        'patient_id' => $this->patient->id,
        'status' => 'closed',
        'started_at' => now()->subMonths(3),
        'closed_at' => now()->subMonths(3),
    ]);
    $this->consultation = Consultation::factory()->create(['visit_id' => $this->pastVisit->id]);
});

function historyUser(Facility $facility, array $permissions): User
{
    $role = Role::factory()->create(['facility_id' => $facility->id, 'permissions' => $permissions]);

    return User::factory()->create(['facility_id' => $facility->id, 'role_id' => $role->id]);
}

it('shows a past visit with clinical notes to a doctor', function () {
    $this->actingAs(historyUser($this->facility, ['consultations.view']))
        ->get(route('patients.history', $this->patient))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('patients/history')
            ->where('patient.patient_number', $this->patient->patient_number)
            ->where('summary.total_visits', 1)
            ->where('visits.data.0.id', $this->pastVisit->id)
            ->where('visits.data.0.consultations.0.chief_complaint', $this->consultation->chief_complaint));
});

it('shows reception the visit without clinical notes', function () {
    $this->actingAs(historyUser($this->facility, ['patients.view']))
        ->get(route('patients.history', $this->patient))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('visits.data.0.id', $this->pastVisit->id)
            ->where('canViewClinical', false)
            ->has('visits.data.0.consultations', 0)
            ->has('visits.data.0.diagnoses', 0));
});

it('refuses a user without either permission', function () {
    $this->actingAs(historyUser($this->facility, ['queue.view']))
        ->get(route('patients.history', $this->patient))
        ->assertForbidden();
});

it('hides a patient from another facility', function () {
    $this->actingAs(historyUser(Facility::factory()->create(), ['patients.view', 'consultations.view']))
        ->get(route('patients.history', $this->patient))
        ->assertNotFound();
});

it('limits the timeline to twenty visits, newest first', function () {
    $newest = Visit::factory()->count(20)->create(['patient_id' => $this->patient->id])->last();

    $this->actingAs(historyUser($this->facility, ['patients.view']))
        ->get(route('patients.history', $this->patient))
        ->assertInertia(fn ($page) => $page
            ->has('visits.data', 20)
            ->where('summary.total_visits', 21)
            ->where('visits.data', fn ($visits) => collect($visits)->doesntContain('id', $this->pastVisit->id)
                && collect($visits)->contains('id', $newest->id)));
});
