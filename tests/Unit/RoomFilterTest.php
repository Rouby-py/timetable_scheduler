<?php

use App\Services\Timetable\RoomFilter;

/*
 * Component tests for the room/instructor eligibility rules (REQ-03..REQ-05).
 * Cases derive from docs/02-test-design/ep-bva.md (EP + BVA tables).
 */

it('classifies classroom capacity for Lecture sessions', function (?int $capacity, bool $expected) {
    expect((new RoomFilter)->isEligible('Lecture', 'Classroom', $capacity))->toBe($expected);
})->with([
    'lecture cap 24 (below boundary)' => [24, false],
    'lecture cap 25 (boundary)' => [25, false],
    'lecture cap 26 (above boundary)' => [26, true],
    'lecture cap null (special partition)' => [null, true],
    'lecture cap 0 (invalid partition)' => [0, false],
    'lecture cap -1 (invalid partition)' => [-1, false],
]);

it('classifies classroom capacity for Tutorial sessions', function (?int $capacity, bool $expected) {
    expect((new RoomFilter)->isEligible('Tutorial', 'Classroom', $capacity))->toBe($expected);
})->with([
    'tutorial cap 1 (minimum valid)' => [1, true],
    'tutorial cap 24 (below boundary)' => [24, true],
    'tutorial cap 25 (boundary)' => [25, true],
    'tutorial cap 26 (above boundary)' => [26, false],
    'tutorial cap null (special partition)' => [null, false],
    'tutorial cap 0 (invalid partition)' => [0, false],
    'tutorial cap -1 (invalid partition)' => [-1, false],
]);

it('only accepts Classroom rooms for Lecture and Tutorial', function (string $type) {
    $filter = new RoomFilter;

    expect($filter->isEligible('Lecture', $type, 50))->toBe($type === 'Classroom')
        ->and($filter->isEligible('Tutorial', $type, 20))->toBe($type === 'Classroom');
})->with(['Classroom', 'ComputerLab', 'PhysicsLab', 'Hall', 'Theater']);

it('matches Lab rooms by room_type substring', function (string $roomType, bool $expected) {
    expect((new RoomFilter)->isEligible('Lab', $roomType, 20))->toBe($expected);
})->with([
    'computer lab' => ['ComputerLab', true],
    'physics lab' => ['PhysicsLab', true],
    'biology lab' => ['BiologyLab', true],
    'drawing lab' => ['DrawingLab', true],
    'plain classroom' => ['Classroom', false],
    'theater' => ['Theater', false],
]);

it('selects the instructor id prefix per session type', function (string $type, string $prefix) {
    expect((new RoomFilter)->instructorIdPrefix($type))->toBe($prefix);
})->with([
    'lecture' => ['Lecture', 'PROF'],
    'tutorial' => ['Tutorial', 'AP'],
    'lab' => ['Lab', 'AP'],
]);

it('documented legacy behavior: unknown session type follows the Lab branch', function () {
    $filter = new RoomFilter;

    expect($filter->isEligible('Seminar', 'ComputerLab', 20))->toBeTrue()
        ->and($filter->instructorIdPrefix('Seminar'))->toBe('AP');
});
