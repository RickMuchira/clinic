<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FormatsVitals;
use App\Models\Charge;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Order;
use App\Models\Patient;
use App\Models\PatientMembership;
use App\Models\Payer;
use App\Models\Prescription;
use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PatientHistoryController extends Controller
{
    use FormatsVitals;

    public function __invoke(Request $request, Patient $patient): Response
    {
        // Reception reaches this with patients.view, doctors with consultations.view.
        abort_unless(
            Gate::any(['patients.view', 'consultations.view'], $patient),
            403,
        );

        // Clinical details are held to the same permission as the visit summary.
        $canViewClinical = $request->user()->can('consultations.view', $patient);
        $allVisits = Visit::query()->where('patient_id', $patient->id);

        $visits = (clone $allVisits)
            ->with([
                'payer:id,facility_id,name,type',
                'charges.service:id,facility_id,name',
                ...($canViewClinical ? [
                    'consultations',
                    'diagnoses',
                    'vitals',
                    'prescriptions.product:id,facility_id,name',
                    'orders.service:id,facility_id,name',
                ] : []),
            ])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (Visit $visit): array => [
                'id' => $visit->id,
                'started_at' => $visit->started_at->toIso8601String(),
                'status' => $visit->status,
                'emergency' => $visit->emergency,
                'is_revisit' => $visit->is_revisit,
                'payer' => $visit->payer?->only(['name', 'type']),
                'charges' => $visit->charges->sortBy('charged_at')->values()->map(fn (Charge $charge): array => [
                    'id' => $charge->id,
                    'service' => $charge->service?->name,
                    'amount' => (string) $charge->total_amount,
                    'currency' => $charge->currency,
                    'status' => $charge->status,
                ]),
                ...($canViewClinical ? $this->clinicalDetails($visit) : [
                    'consultations' => [],
                    'diagnoses' => [],
                    'vitals' => [],
                    'prescriptions' => [],
                    'orders' => [],
                ]),
            ]);

        $firstVisit = (clone $allVisits)->min('started_at');
        $lastVisit = (clone $allVisits)->max('started_at');
        $payerNames = Payer::query()->pluck('name', 'id');

        return Inertia::render('patients/history', [
            'patient' => [
                'name' => $patient->name,
                'patient_number' => $patient->patient_number,
                'sex' => $patient->sex,
                'date_of_birth' => $patient->date_of_birth?->toDateString(),
                'age_years' => $patient->date_of_birth?->age ?? $patient->age_years,
                'age_estimated' => $patient->age_estimated,
                'phone' => $patient->phone,
                'address' => $patient->address,
                'memberships' => PatientMembership::query()
                    ->where('patient_id', $patient->id)
                    ->get()
                    ->map(fn (PatientMembership $membership): array => [
                        'payer' => $payerNames[$membership->payer_id] ?? null,
                        'member_number' => $membership->member_number,
                    ]),
            ],
            'summary' => [
                'total_visits' => $visits->total(),
                'first_visit' => $firstVisit === null ? null : Date::parse($firstVisit)->toIso8601String(),
                'last_visit' => $lastVisit === null ? null : Date::parse($lastVisit)->toIso8601String(),
            ],
            'visits' => $visits,
            'canViewClinical' => $canViewClinical,
            'canViewReception' => $request->user()->can('patients.view', $patient),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function clinicalDetails(Visit $visit): array
    {
        return [
            'consultations' => $visit->consultations->sortBy('recorded_at')->values()
                ->map(fn (Consultation $consultation): array => $consultation->only([
                    'chief_complaint', 'history', 'examination', 'assessment', 'plan',
                ])),
            'diagnoses' => $visit->diagnoses->sortBy('recorded_at')->values()
                ->map(fn (Diagnosis $diagnosis): array => $diagnosis->only(['diagnosis', 'icd_code', 'type'])),
            'vitals' => $visit->vitals->sortBy('recorded_at')->values()
                ->map(fn (Vital $vital): array => $this->formatVitals($vital)),
            'prescriptions' => $visit->prescriptions->sortBy('prescribed_at')->values()
                ->map(fn (Prescription $prescription): array => [
                    'id' => $prescription->id,
                    'medicine_name' => $prescription->product?->name ?? $prescription->external_name,
                    ...$prescription->only(['dose', 'frequency', 'duration', 'status']),
                ]),
            'orders' => $visit->orders->sortBy('ordered_at')->values()
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'service' => $order->service?->name,
                    'status' => $order->status,
                ]),
        ];
    }
}
