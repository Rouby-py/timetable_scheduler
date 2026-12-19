<?php

use App\Models\Room;
use App\Models\Timetable;
use App\Services\Timetable\ConstraintChecker;
use Database\Seeders\AcademicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * ATDD acceptance cases for REQ-13 (docs/03-evidence/atdd-cases.md).
 */

it('AT-01: no two sessions of the same level share a time slot', function () {
    $this->seed(AcademicSeeder::class);

    $this->getJson('/generate-timetable')->assertOk();

    $clashes = Timetable::whereNotNull('course_id')
        ->get()
        ->groupBy(fn ($row) => $row->level.'|'.$row->day.'|'.$row->start_time)
        ->filter(fn ($group) => $group->count() > 1);

    expect($clashes)->toBeEmpty();
});

it('AT-02: returns success false with a clear message when no solution exists', function () {
    $this->seed(AcademicSeeder::class);

    // No rooms at all: every session variable has an empty domain.
    Room::query()->delete();

    $response = $this->getJson('/generate-timetable')->assertOk();

    expect($response->json('success'))->toBeFalse()
        ->and($response->json('message'))->not->toBeEmpty();

    // No partial schedule is persisted.
    expect(Timetable::whereNotNull('course_id')->count())->toBe(0);
});

it('AT-03: sessions of different levels may share a slot', function () {
    $checker = new ConstraintChecker;

    $levelOne = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R1', 'instructor_id' => 'PROF1', 'level' => 1];
    $levelTwo = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R2', 'instructor_id' => 'PROF2', 'level' => 2];

    expect($checker->isConsistentPair($levelOne, $levelTwo))->toBeTrue();
});
