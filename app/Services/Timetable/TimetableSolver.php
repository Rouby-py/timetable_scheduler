<?php

namespace App\Services\Timetable;

/**
 * Backtracking CSP solver with MRV + Degree variable ordering, LCV value
 * ordering and forward checking.
 */
final class TimetableSolver
{
    /** @var array<string, array<string, array<int, array<string, mixed>>>> */
    private array $domain = [];

    /** @var array<string, array<string, array<string, mixed>>> */
    private array $assignment = [];

    /** @var array{backtracks: int, consistency_checks: int, forward_checks: int} */
    private array $statistics = [
        'backtracks' => 0,
        'consistency_checks' => 0,
        'forward_checks' => 0,
    ];

    public function __construct(private readonly ConstraintChecker $checker) {}

    /**
     * @param  array<string, array<string, array<int, array<string, mixed>>>>  $domain
     * @param  array<int, array{course_id: string, type: string}>  $variables
     * @return array<string, array<string, array<string, mixed>>>|null
     */
    public function solve(array $domain, array $variables): ?array
    {
        $this->domain = $domain;
        $this->assignment = [];
        $this->statistics = [
            'backtracks' => 0,
            'consistency_checks' => 0,
            'forward_checks' => 0,
        ];

        return $this->backtrack($variables) ? $this->assignment : null;
    }

    /**
     * @return array{backtracks: int, consistency_checks: int, forward_checks: int}
     */
    public function statistics(): array
    {
        return $this->statistics;
    }

    /**
     * @param  array<int, array{course_id: string, type: string}>  $variables
     */
    private function backtrack(array $variables): bool
    {
        if (count($this->assignment) >= count($variables)) {
            return true;
        }

        $variable = $this->selectUnassignedVariable($variables);

        if ($variable === null) {
            return true;
        }

        $courseId = $variable['course_id'];
        $type = $variable['type'];

        foreach ($this->orderDomainValues($courseId, $type, $variables) as $value) {
            $this->statistics['consistency_checks']++;

            if (! $this->checker->isConsistent($this->assignment, $value)) {
                continue;
            }

            $this->assignment[$courseId][$type] = $value;
            $removedValues = $this->forwardCheck($courseId, $type, $value, $variables);

            if ($this->backtrack($variables)) {
                return true;
            }

            $this->statistics['backtracks']++;
            unset($this->assignment[$courseId][$type]);
            $this->restoreDomains($removedValues);
        }

        return false;
    }

    /**
     * MRV: pick the unassigned variable with the smallest domain.
     * Ties are broken by the degree heuristic (most constraints).
     *
     * @param  array<int, array{course_id: string, type: string}>  $variables
     * @return array{course_id: string, type: string}|null
     */
    public function selectUnassignedVariable(array $variables): ?array
    {
        $unassigned = array_values(array_filter($variables, function (array $var): bool {
            return ! isset($this->assignment[$var['course_id']][$var['type']]);
        }));

        if ($unassigned === []) {
            return null;
        }

        $selected = null;
        $minDomainSize = PHP_INT_MAX;
        $maxDegree = -1;

        foreach ($unassigned as $var) {
            $domainSize = count($this->domain[$var['course_id']][$var['type']]);
            $degree = $this->calculateDegree($var, $unassigned);

            if ($domainSize < $minDomainSize || ($domainSize === $minDomainSize && $degree > $maxDegree)) {
                $minDomainSize = $domainSize;
                $maxDegree = $degree;
                $selected = $var;
            }
        }

        return $selected;
    }

    /**
     * @param  array{course_id: string, type: string}  $variable
     * @param  array<int, array{course_id: string, type: string}>  $unassigned
     */
    public function calculateDegree(array $variable, array $unassigned): int
    {
        $degree = 0;

        foreach ($unassigned as $other) {
            if ($variable !== $other) {
                $degree++;
            }
        }

        return $degree;
    }

    /**
     * LCV: order values by how few options they eliminate for other variables.
     *
     * @param  array<int, array{course_id: string, type: string}>  $variables
     * @return array<int, array<string, mixed>>
     */
    public function orderDomainValues(string $courseId, string $type, array $variables): array
    {
        $domainValues = $this->domain[$courseId][$type];
        $valueConstraints = [];

        foreach ($domainValues as $index => $value) {
            $constraintCount = 0;

            foreach ($variables as $var) {
                if ($var['course_id'] === $courseId && $var['type'] === $type) {
                    continue;
                }

                if (isset($this->assignment[$var['course_id']][$var['type']])) {
                    continue;
                }

                foreach ($this->domain[$var['course_id']][$var['type']] as $otherValue) {
                    if (! $this->checker->isConsistentPair($value, $otherValue)) {
                        $constraintCount++;
                    }
                }
            }

            $valueConstraints[$index] = $constraintCount;
        }

        asort($valueConstraints);

        $orderedValues = [];
        foreach (array_keys($valueConstraints) as $index) {
            $orderedValues[] = $domainValues[$index];
        }

        return $orderedValues;
    }

    /**
     * Remove values of future variables that conflict with the new assignment.
     *
     * @param  array<int, array{course_id: string, type: string}>  $variables
     * @param  array<string, mixed>  $value
     * @return array<string, array<string, array<int, array<string, mixed>>>>
     */
    public function forwardCheck(string $courseId, string $type, array $value, array $variables): array
    {
        $this->statistics['forward_checks']++;
        $removed = [];

        foreach ($variables as $var) {
            if ($var['course_id'] === $courseId && $var['type'] === $type) {
                continue;
            }

            if (isset($this->assignment[$var['course_id']][$var['type']])) {
                continue;
            }

            $varCourseId = $var['course_id'];
            $varType = $var['type'];
            $toRemove = [];

            foreach ($this->domain[$varCourseId][$varType] as $index => $domainValue) {
                if (! $this->checker->isConsistentPair($value, $domainValue)) {
                    $toRemove[] = $index;
                }
            }

            if ($toRemove === []) {
                continue;
            }

            $removed[$varCourseId][$varType] = [];

            foreach (array_reverse($toRemove) as $index) {
                $removed[$varCourseId][$varType][$index] = $this->domain[$varCourseId][$varType][$index];
                unset($this->domain[$varCourseId][$varType][$index]);
            }

            $this->domain[$varCourseId][$varType] = array_values($this->domain[$varCourseId][$varType]);
        }

        return $removed;
    }

    /**
     * @param  array<string, array<string, array<int, array<string, mixed>>>>  $removedValues
     */
    public function restoreDomains(array $removedValues): void
    {
        foreach ($removedValues as $courseId => $types) {
            foreach ($types as $type => $values) {
                foreach ($values as $value) {
                    $this->domain[$courseId][$type][] = $value;
                }
            }
        }
    }
}
