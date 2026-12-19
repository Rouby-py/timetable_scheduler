<?php

use App\Models\Course;
use App\Models\Instructor;
use App\Models\Room;
use App\Models\Timetable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Integration tests for the Eloquent relationship graph (defect DEF-06).
 */

it('exposes belongsTo relations from a timetable row', function () {
    $course = Course::factory()->create(['course_id' => 'CSC111']);
    $instructor = Instructor::factory()->create(['instructor_id' => 'PROF1']);
    $room = Room::factory()->create(['room_id' => 'R1']);

    Timetable::create([
        'day' => 'Sunday',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'level' => '1',
        'room_id' => 'R1',
        'course_id' => 'CSC111',
        'instructor_id' => 'PROF1',
        'session_type' => 'Lecture',
    ]);

    $row = Timetable::with(['course', 'instructor', 'room'])->first();

    expect($row->course)->toBeInstanceOf(Course::class)
        ->and($row->course->course_id)->toBe('CSC111')
        ->and($row->instructor)->toBeInstanceOf(Instructor::class)
        ->and($row->room)->toBeInstanceOf(Room::class);
});

it('exposes hasMany timetable relations from the academic models', function () {
    $course = Course::factory()->create(['course_id' => 'CSC111']);
    $instructor = Instructor::factory()->create(['instructor_id' => 'PROF1']);
    $room = Room::factory()->create(['room_id' => 'R1']);

    foreach (['Sunday', 'Monday'] as $day) {
        Timetable::create([
            'day' => $day,
            'start_time' => '09:00',
            'end_time' => '10:30',
            'level' => '1',
            'room_id' => 'R1',
            'course_id' => 'CSC111',
            'instructor_id' => 'PROF1',
            'session_type' => 'Lecture',
        ]);
    }

    expect($course->timetable)->toHaveCount(2)
        ->and($instructor->timetable)->toHaveCount(2)
        ->and($room->timetable)->toHaveCount(2);
});
