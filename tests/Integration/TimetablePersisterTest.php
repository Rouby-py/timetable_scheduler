<?php

use App\Models\Course;
use App\Models\Instructor;
use App\Models\Room;
use App\Models\Timetable;
use App\Services\Timetable\TimetablePersister;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Integration tests: TimetablePersister + SQLite transaction (REQ-09).
 */

function seedReferenceData(): void
{
    Course::factory()->create(['course_id' => 'CSC111']);
    Instructor::factory()->create(['instructor_id' => 'PROF1']);
    Room::factory()->create(['room_id' => 'R1']);
}

it('replaces scheduled rows and stores level and session type', function () {
    seedReferenceData();

    Timetable::create([
        'day' => 'Monday',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'level' => '2',
        'room_id' => 'R1',
        'course_id' => 'CSC111',
        'instructor_id' => 'PROF1',
        'session_type' => 'Lecture',
    ]);

    $assignment = [
        'CSC111' => [
            'Lecture' => [
                'slot' => 'Sunday-09:00-10:30',
                'room_id' => 'R1',
                'instructor_id' => 'PROF1',
            ],
        ],
    ];

    (new TimetablePersister)->persist($assignment, ['CSC111' => 1]);

    $rows = Timetable::whereNotNull('course_id')->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->day)->toBe('Sunday')
        ->and($rows->first()->start_time)->toBe('09:00')
        ->and($rows->first()->end_time)->toBe('10:30')
        ->and($rows->first()->level)->toBe('1')
        ->and($rows->first()->session_type)->toBe('Lecture');
});

it('keeps placeholder rows whose course_id is null', function () {
    seedReferenceData();

    Timetable::create([
        'day' => 'Monday',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'level' => '1',
        'room_id' => null,
        'course_id' => null,
        'instructor_id' => null,
    ]);

    (new TimetablePersister)->persist([], []);

    expect(Timetable::whereNull('course_id')->count())->toBe(1);
});

it('rolls back the whole write when an insert fails', function () {
    seedReferenceData();

    Timetable::create([
        'day' => 'Monday',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'level' => '1',
        'room_id' => 'R1',
        'course_id' => 'CSC111',
        'instructor_id' => 'PROF1',
        'session_type' => 'Lecture',
    ]);

    $assignment = [
        'CSC111' => [
            'Lecture' => [
                'slot' => 'Sunday-09:00-10:30',
                'room_id' => 'DOES-NOT-EXIST',
                'instructor_id' => null,
            ],
        ],
    ];

    expect(fn () => (new TimetablePersister)->persist($assignment, []))
        ->toThrow(QueryException::class);

    // The delete and the failed insert were rolled back together.
    expect(Timetable::where('course_id', 'CSC111')->count())->toBe(1);
});
