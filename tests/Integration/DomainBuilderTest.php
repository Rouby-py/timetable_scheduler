<?php

use App\Models\Course;
use App\Models\Instructor;
use App\Models\Room;
use App\Services\Timetable\DomainBuilder;
use App\Services\Timetable\RoomFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Integration tests: DomainBuilder + Eloquent models + SQLite.
 */

it('builds type-specific domains from rooms and qualified instructors', function () {
    $course = Course::factory()->create([
        'course_id' => 'CSC111',
        'course_type' => 'Lecture,Tutorial,Lab',
    ]);
    $professor = Instructor::factory()->professor()->create();
    $assistant = Instructor::factory()->assistant()->create();
    $course->qualifiedInstructors()->attach([
        $professor->instructor_id,
        $assistant->instructor_id,
    ]);

    Room::factory()->largeClassroom(50)->create(['room_id' => 'LARGE']);
    Room::factory()->smallClassroom(20)->create(['room_id' => 'SMALL']);
    Room::factory()->lab('ComputerLab')->create(['room_id' => 'LAB']);

    $domain = (new DomainBuilder(new RoomFilter))->build(['CSC111'], ['Sunday-09:00-10:30']);

    expect(array_keys($domain['CSC111']))->toBe(['Lecture', 'Tutorial', 'Lab']);

    foreach ($domain['CSC111']['Lecture'] as $value) {
        expect($value['room_id'])->toBe('LARGE')
            ->and($value['instructor_id'])->toBe($professor->instructor_id);
    }

    foreach ($domain['CSC111']['Tutorial'] as $value) {
        expect($value['room_id'])->toBe('SMALL')
            ->and($value['instructor_id'])->toBe($assistant->instructor_id);
    }

    foreach ($domain['CSC111']['Lab'] as $value) {
        expect($value['room_id'])->toBe('LAB')
            ->and($value['instructor_id'])->toBe($assistant->instructor_id);
    }
});

it('falls back to a null instructor when no qualified instructor matches the type', function () {
    $course = Course::factory()->create([
        'course_id' => 'MTH111',
        'course_type' => 'Tutorial',
    ]);
    // Only a professor is qualified, but Tutorials require an AP.
    $professor = Instructor::factory()->professor()->create();
    $course->qualifiedInstructors()->attach($professor->instructor_id);

    Room::factory()->smallClassroom(20)->create(['room_id' => 'SMALL']);

    $domain = (new DomainBuilder(new RoomFilter))->build(['MTH111'], ['Sunday-09:00-10:30']);

    expect($domain['MTH111']['Tutorial'])->not->toBeEmpty();

    foreach ($domain['MTH111']['Tutorial'] as $value) {
        expect($value['instructor_id'])->toBeNull();
    }
});

it('produces an empty domain when no room matches the session type', function () {
    $course = Course::factory()->create([
        'course_id' => 'PHY113',
        'course_type' => 'Lecture',
    ]);
    $professor = Instructor::factory()->professor()->create();
    $course->qualifiedInstructors()->attach($professor->instructor_id);

    // Only a small classroom exists: ineligible for a Lecture.
    Room::factory()->smallClassroom(20)->create();

    $domain = (new DomainBuilder(new RoomFilter))->build(['PHY113'], ['Sunday-09:00-10:30']);

    expect($domain['PHY113']['Lecture'])->toBeEmpty();
});

it('creates one variable per comma-separated session type', function () {
    Course::factory()->create(['course_id' => 'CSC114', 'course_type' => 'Lecture,Lab']);
    Room::factory()->largeClassroom()->create();
    Room::factory()->lab()->create();

    $domain = (new DomainBuilder(new RoomFilter))->build(['CSC114'], ['Sunday-09:00-10:30']);

    expect(array_keys($domain['CSC114']))->toBe(['Lecture', 'Lab']);
});

it('attaches the course level to every domain value', function () {
    $course = Course::factory()->create([
        'course_id' => 'CSC111',
        'course_type' => 'Lecture',
    ]);
    $professor = Instructor::factory()->professor()->create();
    $course->qualifiedInstructors()->attach($professor->instructor_id);

    Room::factory()->largeClassroom(50)->create(['room_id' => 'LARGE']);

    $domain = (new DomainBuilder(new RoomFilter))->build(
        ['CSC111'],
        ['Sunday-09:00-10:30'],
        ['CSC111' => 1],
    );

    expect($domain['CSC111']['Lecture'])->not->toBeEmpty();

    foreach ($domain['CSC111']['Lecture'] as $value) {
        expect($value['level'])->toBe(1);
    }
});
