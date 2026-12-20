<?php

namespace App\Services\Timetable;

/**
 * Binary and partial-assignment consistency checks for the timetable CSP.
 *
 * Rules: REQ-06 (no instructor double-booking), REQ-07 (no room double-booking)
 * and, once the level is known for both values, REQ-13 (no same-level clash).
 */
final class ConstraintChecker
{
    /**
     * @param  array{slot: string, room_id: string|null, instructor_id: string|null}  $first
     * @param  array{slot: string, room_id: string|null, instructor_id: string|null}  $second
     */
    public function isConsistentPair(array $first, array $second): bool
    {
        if ($first['slot'] !== $second['slot']) {
            return true; // Different slots can never conflict.
        }

        if (
            $first['instructor_id'] !== null
            && $second['instructor_id'] !== null
            && $first['instructor_id'] === $second['instructor_id']
        ) {
            return false; // REQ-06
        }

        if ($this->sharesStudentLevel($first, $second)) {
            return false; // REQ-13
        }

        return $first['room_id'] !== $second['room_id']; // REQ-07
    }

    /**
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     */
    private function sharesStudentLevel(array $first, array $second): bool
    {
        $firstLevel = $first['level'] ?? null;
        $secondLevel = $second['level'] ?? null;

        return $firstLevel !== null && $secondLevel !== null && $firstLevel === $secondLevel;
    }

    /**
     * Check a candidate value against every value already assigned.
     *
     * @param  array<string, array<string, array{slot: string, room_id: string|null, instructor_id: string|null}>>  $assignment
     * @param  array{slot: string, room_id: string|null, instructor_id: string|null}  $candidate
     */
    public function isConsistent(array $assignment, array $candidate): bool
    {
        foreach ($assignment as $types) {
            foreach ($types as $assigned) {
                if (! $this->isConsistentPair($candidate, $assigned)) {
                    return false;
                }
            }
        }

        return true;
    }
}
