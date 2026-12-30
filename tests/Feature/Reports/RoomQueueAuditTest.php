<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\InteractiveDemoSeeder;

function roomForQueueAudit(Branch $branch, string $name): Room
{
    return Room::withoutGlobalScopes()->firstOrCreate(
        [
            'facility_id' => $branch->facility_id,
            'branch_id' => $branch->id,
            'name' => $name,
        ],
        ['type' => 'triage', 'is_active' => true],
    );
}

it('audits each selected room once per session and skips all-room views', function () {
    app(InteractiveDemoSeeder::class)->run();
    $branch = Branch::withoutGlobalScopes()->where('code', 'MAIN')->firstOrFail();
    $user = User::query()->where('username', 'demo.admin')->firstOrFail();
    $this->actingAs($user)->withSession(['branch_id' => $branch->id]);

    $first = roomForQueueAudit($branch, 'First audit room');
    $second = roomForQueueAudit($branch, 'Second audit room');

    $this->get(route('triage.index', ['room' => $first->id]))->assertOk();
    $this->get(route('triage.index', ['room' => $second->id]))->assertOk();
    $this->get(route('triage.index', ['room' => $first->id]))->assertOk();
    $this->get(route('triage.index'))->assertOk();

    $events = AuditLog::query()->where('event', 'room.viewed')->get();

    expect($events)->toHaveCount(2)
        ->and($events->pluck('subject_id')->all())->toEqualCanonicalizing([$first->id, $second->id]);

    foreach ([$first, $second] as $room) {
        $event = $events->firstWhere('subject_id', $room->id);

        expect($event->user_id)->toBe($user->id)
            ->and($event->facility_id)->toBe($room->facility_id)
            ->and($event->subject_type)->toBe($room->getMorphClass())
            ->and($event->metadata)->toBe([
                'room_id' => $room->id,
                'room_type' => 'triage',
                'station' => 'triage.index',
            ]);
    }
});
