<?php

use App\Models\Timetable;
use Database\Seeders\AcademicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * System tests against the real HTTP endpoints (REQ-09, REQ-10, REQ-11).
 */

it('generates and persists a conflict-free timetable', function () {
    $this->seed(AcademicSeeder::class);

    $response = $this->getJson('/generate-timetable')->assertOk();

    expect($response->json('success'))->toBeTrue()
        ->and($response->json('assignments'))->toBe(17);

    $rows = Timetable::whereNotNull('course_id')->get();

    expect($rows)->not->toBeEmpty();

    $instructorClashes = $rows->whereNotNull('instructor_id')
        ->groupBy(fn ($row) => $row->day.$row->start_time.$row->instructor_id)
        ->filter(fn ($group) => $group->count() > 1);

    $roomClashes = $rows
        ->groupBy(fn ($row) => $row->day.$row->start_time.$row->room_id)
        ->filter(fn ($group) => $group->count() > 1);

    expect($instructorClashes)->toBeEmpty()
        ->and($roomClashes)->toBeEmpty();

    // REQ-02: every persisted session uses one of the 20 weekly slots.
    $validDays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'];
    $validBlocks = [
        ['09:00', '10:30'],
        ['10:45', '12:15'],
        ['12:30', '14:00'],
        ['14:15', '15:45'],
    ];

    foreach ($rows as $row) {
        expect($validDays)->toContain($row->day)
            ->and($validBlocks)->toContain([$row->start_time, $row->end_time]);
    }
});

it('is idempotent: regenerating replaces the previous schedule', function () {
    $this->seed(AcademicSeeder::class);

    $this->getJson('/generate-timetable')->assertOk();
    $firstCount = Timetable::whereNotNull('course_id')->count();

    $this->getJson('/generate-timetable')->assertOk();

    expect(Timetable::whereNotNull('course_id')->count())->toBe($firstCount);
});

it('returns the persisted timetable from getAssignment', function () {
    $this->seed(AcademicSeeder::class);
    $this->getJson('/generate-timetable')->assertOk();

    $response = $this->getJson('/getAssignment')->assertOk();

    expect($response->json('success'))->toBeTrue()
        ->and($response->json('data'))->toHaveCount(17)
        ->and($response->json('assignments'))->toBe(17);
});

it('filters getAssignment by level', function () {
    $this->seed(AcademicSeeder::class);
    $this->getJson('/generate-timetable')->assertOk();

    foreach ([1, 2, 3, 4] as $level) {
        $response = $this->getJson('/getAssignment?level='.$level)->assertOk();

        $sessions = collect($response->json('data'))->flatMap(fn ($types) => array_values($types));

        $expected = Timetable::whereNotNull('course_id')->where('level', (string) $level)->count();

        expect($sessions)->toHaveCount($expected);
    }
});

it('rejects out-of-range and non-integer level filters', function (string $level) {
    $this->getJson('/getAssignment?level='.$level)->assertStatus(422);
})->with(['0', '5', 'abc', '-1', '1.5']);

it('returns an empty successful payload when nothing is saved', function () {
    $response = $this->getJson('/getAssignment')->assertOk();

    expect($response->json('success'))->toBeTrue()
        ->and($response->json('data'))->toBe([]);
});
