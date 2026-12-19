<?php

namespace App\Services\Timetable;

use App\Models\Timetable;
use Illuminate\Support\Facades\DB;

/**
 * Persists a solved assignment atomically (REQ-09).
 */
final class TimetablePersister
{
    /**
     * @param  array<string, array<string, array<string, mixed>>>  $assignment
     * @param  array<string, int>  $courseLevels
     */
    public function persist(array $assignment, array $courseLevels): void
    {
        DB::transaction(function () use ($assignment, $courseLevels): void {
            Timetable::whereNotNull('course_id')->delete();

            foreach ($assignment as $courseId => $types) {
                foreach ($types as $type => $value) {
                    $level = $this->resolveLevel($value, $courseId, $courseLevels);
                    [$day, $startTime, $endTime] = explode('-', $value['slot']);

                    Timetable::create([
                        'day' => $day,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'level' => (string) $level,
                        'room_id' => $value['room_id'],
                        'course_id' => $courseId,
                        'instructor_id' => $value['instructor_id'],
                        'session_type' => $type,
                    ]);
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $value
     * @param  array<string, int>  $courseLevels
     */
    private function resolveLevel(array $value, string $courseId, array $courseLevels): int
    {
        return $value['level'] ?? $courseLevels[$courseId] ?? 1;
    }
}
