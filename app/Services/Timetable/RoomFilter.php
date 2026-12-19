<?php

namespace App\Services\Timetable;

/**
 * Classifies rooms and instructor-id prefixes for a given session type.
 *
 * Rules (see docs/01-planning/requirements.md REQ-03..REQ-05):
 *  - Lecture  : Classroom with capacity > 25 or NULL, instructor id starts with PROF
 *  - Tutorial : Classroom with capacity <= 25 (non NULL), instructor id starts with AP
 *  - Lab      : any room whose type contains "Lab", instructor id starts with AP
 *  - unknown  : follows the legacy "else" branch (treated as Lab)
 */
final class RoomFilter
{
    public function isEligible(string $sessionType, string $roomType, ?int $capacity): bool
    {
        if ($sessionType === 'Lecture') {
            return $roomType === 'Classroom'
                && ($capacity === null || $capacity > 25);
        }

        if ($sessionType === 'Tutorial') {
            return $roomType === 'Classroom'
                && $capacity !== null
                && $capacity > 0
                && $capacity <= 25;
        }

        // Lab and any unknown session type keep the original fallback behavior.
        return str_contains($roomType, 'Lab');
    }

    public function instructorIdPrefix(string $sessionType): string
    {
        return $sessionType === 'Lecture' ? 'PROF' : 'AP';
    }
}
