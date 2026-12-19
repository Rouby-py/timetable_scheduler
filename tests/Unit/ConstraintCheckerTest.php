<?php

use App\Services\Timetable\ConstraintChecker;

/*
 * Decision-table tests for isConsistentPair (docs/02-test-design/decision-table.md).
 * Covers REQ-06 (instructor conflict) and REQ-07 (room conflict).
 */

function assignmentValue(string $slot, string $room, ?string $instructor): array
{
    return ['slot' => $slot, 'room_id' => $room, 'instructor_id' => $instructor];
}

it('applies the base decision table', function (string $rule, array $first, array $second, bool $expected) {
    expect((new ConstraintChecker)->isConsistentPair($first, $second))->toBe($expected);
})->with([
    'R1 different slots always accepted' => [
        'R1', assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Monday-09:00-10:30', 'R1', 'PROF1'), true,
    ],
    'R2 same slot, distinct rooms and instructors' => [
        'R2', assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R2', 'PROF2'), true,
    ],
    'R3 same slot, same instructor, distinct rooms' => [
        'R3', assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R2', 'PROF1'), false,
    ],
    'R4 same slot, same room, distinct instructors' => [
        'R4', assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF2'), false,
    ],
    'R5 same slot, same room, same instructor' => [
        'R5', assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), false,
    ],
    'R6 same slot, both instructors null, distinct rooms' => [
        'R6', assignmentValue('Sunday-09:00-10:30', 'R1', null), assignmentValue('Sunday-09:00-10:30', 'R2', null), true,
    ],
    'R7 same slot, one instructor null, distinct rooms' => [
        'R7', assignmentValue('Sunday-09:00-10:30', 'R1', null), assignmentValue('Sunday-09:00-10:30', 'R2', 'PROF1'), true,
    ],
]);

it('is symmetric for every decision-table rule', function (array $first, array $second, bool $expected) {
    $checker = new ConstraintChecker;

    expect($checker->isConsistentPair($first, $second))->toBe($expected)
        ->and($checker->isConsistentPair($second, $first))->toBe($expected);
})->with([
    'accept' => [assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R2', 'PROF2'), true],
    'instructor conflict' => [assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R2', 'PROF1'), false],
    'room conflict' => [assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1'), assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF2'), false],
]);

it('checks a candidate against every value already assigned', function () {
    $checker = new ConstraintChecker;
    $assignment = [
        'CSC111' => ['Lecture' => assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF1')],
        'CSC114' => ['Lab' => assignmentValue('Sunday-09:00-10:30', 'R2', 'AP1')],
    ];

    expect($checker->isConsistent($assignment, assignmentValue('Sunday-09:00-10:30', 'R3', 'PROF2')))->toBeTrue()
        ->and($checker->isConsistent($assignment, assignmentValue('Sunday-09:00-10:30', 'R3', 'PROF1')))->toBeFalse()
        ->and($checker->isConsistent($assignment, assignmentValue('Sunday-09:00-10:30', 'R1', 'PROF2')))->toBeFalse();
});

/*
 * REQ-13 decision-table extension (C4: same student level).
 */

it('rejects two sessions of the same level in the same slot', function () {
    $first = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R1', 'instructor_id' => 'PROF1', 'level' => 1];
    $second = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R2', 'instructor_id' => 'PROF2', 'level' => 1];

    expect((new ConstraintChecker)->isConsistentPair($first, $second))->toBeFalse();
});

it('accepts sessions of different levels in the same slot', function () {
    $first = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R1', 'instructor_id' => 'PROF1', 'level' => 1];
    $second = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R2', 'instructor_id' => 'PROF2', 'level' => 2];

    expect((new ConstraintChecker)->isConsistentPair($first, $second))->toBeTrue();
});

it('accepts same-slot sessions when a level is unknown', function (?int $firstLevel, ?int $secondLevel) {
    $first = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R1', 'instructor_id' => 'PROF1', 'level' => $firstLevel];
    $second = ['slot' => 'Sunday-09:00-10:30', 'room_id' => 'R2', 'instructor_id' => 'PROF2', 'level' => $secondLevel];

    expect((new ConstraintChecker)->isConsistentPair($first, $second))->toBeTrue();
})->with([
    'both unknown' => [null, null],
    'first unknown' => [null, 1],
    'second unknown' => [1, null],
]);
