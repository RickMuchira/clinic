<?php

use App\Models\Branch;
use App\Models\Charge;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Price;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Str;

/**
 * @return array{facility: Facility, branch: Branch, patient: Patient, visit: Visit, user: User}
 */
function billingLineStateFixture(array $permissions = ['billing.view']): array
{
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
    ]);
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => $permissions,
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);

    return compact('facility', 'branch', 'patient', 'visit', 'user');
}

/**
 * @param  array{facility: Facility, branch: Branch, patient: Patient, visit: Visit, user: User}  $fixture
 * @return array{invoice: Invoice, item: InvoiceItem}
 */
function invoiceLineForState(
    array $fixture,
    Charge $charge,
    string $invoiceStatus = 'open',
    string $itemStatus = 'active',
): array {
    $invoice = Invoice::create([
        'facility_id' => $fixture['facility']->id,
        'branch_id' => $fixture['branch']->id,
        'visit_id' => $charge->visit_id,
        'payer_id' => $charge->payer_id,
        'invoice_number' => 'INV-0000000001',
        'currency' => $charge->currency,
        'total_amount' => $charge->total_amount,
        'status' => $invoiceStatus,
        'issued_at' => now(),
    ]);
    $item = InvoiceItem::create([
        'facility_id' => $fixture['facility']->id,
        'invoice_id' => $invoice->id,
        'charge_id' => $charge->id,
        'description' => 'Test line item',
        'quantity' => $charge->quantity,
        'unit_price' => $charge->unit_price,
        'total_amount' => $charge->total_amount,
        'status' => $itemStatus,
    ]);

    return compact('invoice', 'item');
}

/**
 * @param  array{facility: Facility, branch: Branch, patient: Patient, visit: Visit, user: User}  $fixture
 */
function billingLineStateProps(object $test, array $fixture): array
{
    return $test->actingAs($fixture['user'])
        ->withSession(['branch_id' => $fixture['branch']->id])
        ->get(route('billing.index'))
        ->assertOk()
        ->viewData('page')['props'];
}

it('marks a paid triage-procedure charge as paid on the bill', function () {
    $fixture = billingLineStateFixture([
        'billing.view',
        'billing.create_invoice',
        'billing.take_payment',
        'triage.record',
    ]);
    $service = Service::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'category' => 'procedure',
    ]);
    Price::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'service_id' => $service->id,
        'amount' => '30.00',
    ]);
    $room = Room::withoutGlobalScopes()->create([
        'facility_id' => $fixture['facility']->id,
        'branch_id' => $fixture['branch']->id,
        'name' => 'Triage',
        'type' => 'triage',
        'is_active' => true,
    ]);
    QueueEntry::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'branch_id' => $fixture['branch']->id,
        'patient_id' => $fixture['patient']->id,
        'visit_id' => $fixture['visit']->id,
        'room_id' => $room->id,
        'status' => 'waiting',
    ]);

    $this->actingAs($fixture['user'])
        ->withSession(['branch_id' => $fixture['branch']->id])
        ->post(route('visits.procedures.store', $fixture['visit']), [
            'service_id' => $service->id,
            'quantity' => 1,
        ])
        ->assertSessionHasNoErrors();

    $charge = Charge::query()
        ->where('visit_id', $fixture['visit']->id)
        ->where('charge_source_type', 'triage_procedure')
        ->firstOrFail();

    $this->post(route('billing.invoices.store', $fixture['visit']), ['currency' => 'SSP'])
        ->assertSessionHasNoErrors();
    $invoice = Invoice::query()->where('visit_id', $fixture['visit']->id)->firstOrFail();

    $this->post(route('billing.payments.store', $invoice), [
        'method' => 'mobile_money',
        'currency' => 'SSP',
        'amount' => '30.00',
        'reference' => 'STATE-TEST',
        'idempotency_key' => (string) Str::uuid(),
    ])->assertSessionHasNoErrors();

    $charge->refresh();
    $props = billingLineStateProps($this, $fixture);

    expect($charge->status)->toBe('paid')
        ->and($props['invoices']['data'][0]['items'][0]['display_state'])->toBe('paid');
});

it('shows dispensed before paid when a prescription charge is paid', function () {
    $fixture = billingLineStateFixture();
    $service = Service::factory()->create(['facility_id' => $fixture['facility']->id]);
    $prescription = Prescription::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'branch_id' => $fixture['branch']->id,
        'visit_id' => $fixture['visit']->id,
        'patient_id' => $fixture['patient']->id,
        'prescriber_id' => $fixture['user']->id,
        'status' => 'dispensed',
    ]);
    $charge = Charge::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'visit_id' => $fixture['visit']->id,
        'service_id' => $service->id,
        'charge_source_type' => 'prescription',
        'charge_source_id' => $prescription->id,
        'status' => 'paid',
    ]);
    $line = invoiceLineForState($fixture, $charge, 'paid', 'paid');
    Payment::create([
        'facility_id' => $fixture['facility']->id,
        'invoice_id' => $line['invoice']->id,
        'method' => 'mobile_money',
        'currency' => 'SSP',
        'amount' => $charge->total_amount,
        'exchange_rate' => '1.00000000',
        'invoice_amount' => $charge->total_amount,
        'reference' => 'STATE-TEST',
        'idempotency_key' => (string) Str::uuid(),
        'received_by' => $fixture['user']->id,
        'paid_at' => now(),
    ]);

    $props = billingLineStateProps($this, $fixture);
    $item = collect($props['invoices']['data'])->flatMap(fn ($invoice) => $invoice['items'])
        ->firstWhere('id', $line['item']->id);

    expect($item['display_state'])->toBe('dispensed');
});

it('shows voided before dispensed for a voided prescription charge', function () {
    $fixture = billingLineStateFixture();
    $service = Service::factory()->create(['facility_id' => $fixture['facility']->id]);
    $prescription = Prescription::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'branch_id' => $fixture['branch']->id,
        'visit_id' => $fixture['visit']->id,
        'patient_id' => $fixture['patient']->id,
        'prescriber_id' => $fixture['user']->id,
        'status' => 'dispensed',
    ]);
    $charge = Charge::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'visit_id' => $fixture['visit']->id,
        'service_id' => $service->id,
        'charge_source_type' => 'prescription',
        'charge_source_id' => $prescription->id,
        'status' => 'void',
    ]);
    $line = invoiceLineForState($fixture, $charge, 'open', 'void');

    $props = billingLineStateProps($this, $fixture);
    $item = collect($props['invoices']['data'])->flatMap(fn ($invoice) => $invoice['items'])
        ->firstWhere('id', $line['item']->id);

    expect($item['display_state'])->toBe('voided');
});

it('shows an unpaid insurer charge as invoiced', function () {
    $fixture = billingLineStateFixture();
    $payer = Payer::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'type' => 'sponsor',
    ]);
    $fixture['visit']->update(['payer_id' => $payer->id]);
    $service = Service::factory()->create(['facility_id' => $fixture['facility']->id]);
    $charge = Charge::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'visit_id' => $fixture['visit']->id,
        'service_id' => $service->id,
        'payer_id' => $payer->id,
        'charge_source_type' => 'test_order',
        'charge_source_id' => (string) Str::uuid(),
        'status' => 'invoiced',
    ]);
    $line = invoiceLineForState($fixture, $charge);

    $props = billingLineStateProps($this, $fixture);
    $item = collect($props['invoices']['data'])->flatMap(fn ($invoice) => $invoice['items'])
        ->firstWhere('id', $line['item']->id);

    expect($item['display_state'])->toBe('invoiced');
});

it('shows a fresh charge as pending', function () {
    $fixture = billingLineStateFixture();
    $service = Service::factory()->create(['facility_id' => $fixture['facility']->id]);
    $charge = Charge::factory()->create([
        'facility_id' => $fixture['facility']->id,
        'visit_id' => $fixture['visit']->id,
        'service_id' => $service->id,
    ]);

    $props = billingLineStateProps($this, $fixture);
    $line = collect($props['pendingVisits']['data'])
        ->flatMap(fn ($visit) => collect($visit['charge_groups'])->flatMap(fn ($group) => $group['charges']))
        ->firstWhere('id', $charge->id);

    expect($line['display_state'])->toBe('pending');
});
