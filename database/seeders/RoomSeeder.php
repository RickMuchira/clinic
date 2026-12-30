<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (Branch::withoutGlobalScopes()->orderBy('facility_id')->orderBy('id')->get() as $branch) {
                foreach ([
                    ['name' => 'Reception', 'type' => 'reception'],
                    ['name' => 'Reception 2', 'type' => 'reception'],
                    ['name' => 'Triage Room 1', 'type' => 'triage'],
                    ['name' => 'Triage Room 2', 'type' => 'triage'],
                    ['name' => 'Triage Room 3', 'type' => 'triage'],
                    ['name' => 'Triage Room 4', 'type' => 'triage'],
                    ['name' => 'Triage Room 5', 'type' => 'triage'],
                    ['name' => 'Consultation Room 1', 'type' => 'consultation'],
                    ['name' => 'Consultation Room 2', 'type' => 'consultation'],
                    ['name' => 'Consultation Room 3', 'type' => 'consultation'],
                    ['name' => 'Consultation Room 4', 'type' => 'consultation'],
                    ['name' => 'Consultation Room 5', 'type' => 'consultation'],
                    ['name' => 'Laboratory', 'type' => 'laboratory'],
                    ['name' => 'Laboratory 2', 'type' => 'laboratory'],
                    ['name' => 'Cashier', 'type' => 'billing'],
                    ['name' => 'Cashier 2', 'type' => 'billing'],
                    ['name' => 'Pharmacy', 'type' => 'pharmacy'],
                    ['name' => 'Pharmacy 2', 'type' => 'pharmacy'],
                ] as $roomData) {
                    // firstOrCreate, so re-seeding does not undo changes made in Setup.
                    Room::withoutGlobalScopes()->firstOrCreate(
                        [
                            'facility_id' => $branch->facility_id,
                            'branch_id' => $branch->id,
                            'name' => $roomData['name'],
                        ],
                        [
                            'type' => $roomData['type'],
                            'is_active' => true,
                        ],
                    );
                }
            }
        });
    }
}
