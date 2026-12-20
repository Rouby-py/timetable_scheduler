<?php

use App\Services\Timetable\ConstraintChecker;
use App\Services\Timetable\TimetableSolver;

/*
 * White-box component tests for TimetableSolver (MRV, LCV, forward checking).
 */

function primeSolver(TimetableSolver $solver, array $domain, array $assignment = []): void
{
    (new ReflectionProperty($solver, 'domain'))->setValue($solver, $domain);
    (new ReflectionProperty($solver, 'assignment'))->setValue($solver, $assignment);
}

function solverDomain(TimetableSolver $solver): array
{
    return (new ReflectionProperty($solver, 'domain'))->getValue($solver);
}

it('finds a conflict-free assignment for a small instance', function () {
    $domain = [
        'A' => ['Lecture' => [
            ['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => 'P1'],
            ['slot' => 'S1', 'room_id' => 'R2', 'instructor_id' => 'P2'],
        ]],
        'B' => ['Lecture' => [
            ['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => 'P2'],
            ['slot' => 'S2', 'room_id' => 'R1', 'instructor_id' => 'P1'],
        ]],
    ];
    $variables = [
        ['course_id' => 'A', 'type' => 'Lecture'],
        ['course_id' => 'B', 'type' => 'Lecture'],
    ];

    $assignment = (new TimetableSolver(new ConstraintChecker))->solve($domain, $variables);

    expect($assignment)->not->toBeNull()
        ->and($assignment)->toHaveKeys(['A', 'B'])
        ->and($assignment['A']['Lecture']['slot'] === $assignment['B']['Lecture']['slot']
            && $assignment['A']['Lecture']['room_id'] === $assignment['B']['Lecture']['room_id'])->toBeFalse();
});

it('returns null when the instance is unsatisfiable', function () {
    $domain = [
        'A' => ['Lecture' => [['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null]]],
        'B' => ['Lecture' => [['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null]]],
    ];
    $variables = [
        ['course_id' => 'A', 'type' => 'Lecture'],
        ['course_id' => 'B', 'type' => 'Lecture'],
    ];

    expect((new TimetableSolver(new ConstraintChecker))->solve($domain, $variables))->toBeNull();
});

it('MRV selects the variable with the smallest remaining domain', function () {
    $solver = new TimetableSolver(new ConstraintChecker);
    primeSolver($solver, [
        'A' => ['Lecture' => array_fill(0, 5, ['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null])],
        'B' => ['Lecture' => array_fill(0, 2, ['slot' => 'S1', 'room_id' => 'R2', 'instructor_id' => null])],
        'C' => ['Lecture' => array_fill(0, 4, ['slot' => 'S2', 'room_id' => 'R3', 'instructor_id' => null])],
    ]);

    $selected = $solver->selectUnassignedVariable([
        ['course_id' => 'A', 'type' => 'Lecture'],
        ['course_id' => 'B', 'type' => 'Lecture'],
        ['course_id' => 'C', 'type' => 'Lecture'],
    ]);

    expect($selected['course_id'])->toBe('B');
});

it('LCV tries the least constraining value first', function () {
    $solver = new TimetableSolver(new ConstraintChecker);
    $conflicting = ['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null];
    $free = ['slot' => 'S2', 'room_id' => 'R1', 'instructor_id' => null];

    primeSolver($solver, [
        'A' => ['Lecture' => [$conflicting, $free]],
        'B' => ['Lecture' => [['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null]]],
    ]);

    $ordered = $solver->orderDomainValues('A', 'Lecture', [
        ['course_id' => 'A', 'type' => 'Lecture'],
        ['course_id' => 'B', 'type' => 'Lecture'],
    ]);

    expect($ordered[0]['slot'])->toBe('S2')
        ->and($ordered[1]['slot'])->toBe('S1');
});

it('forward checking prunes conflicting values and restore puts them back', function () {
    $solver = new TimetableSolver(new ConstraintChecker);
    $value = ['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null];

    primeSolver($solver, [
        'A' => ['Lecture' => [$value]],
        'B' => ['Lecture' => [
            ['slot' => 'S1', 'room_id' => 'R1', 'instructor_id' => null],
            ['slot' => 'S2', 'room_id' => 'R2', 'instructor_id' => null],
        ]],
    ]);

    $variables = [
        ['course_id' => 'A', 'type' => 'Lecture'],
        ['course_id' => 'B', 'type' => 'Lecture'],
    ];

    $removed = $solver->forwardCheck('A', 'Lecture', $value, $variables);

    expect(solverDomain($solver)['B']['Lecture'])->toHaveCount(1)
        ->and($removed['B']['Lecture'])->toHaveCount(1);

    $solver->restoreDomains($removed);

    expect(solverDomain($solver)['B']['Lecture'])->toHaveCount(2);
});
