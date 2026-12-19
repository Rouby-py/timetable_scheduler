<?php

namespace App\Services\Timetable;

use App\Models\Course;
use App\Models\Room;

/**
 * Builds the CSP domain: for every (course, session type) pair, the list of
 * feasible (slot, room, instructor) triples.
 */
final class DomainBuilder
{
    public function __construct(private readonly RoomFilter $roomFilter) {}

    /**
     * @param  array<int, string>  $courseIds
     * @param  array<int, string>  $slots
     * @param  array<string, int>  $courseLevels
     * @return array<string, array<string, array<int, array{slot: string, room_id: string, instructor_id: string|null, level: int|null}>>>
     */
    public function build(array $courseIds, array $slots, array $courseLevels = []): array
    {
        $courses = Course::with('qualifiedInstructors')
            ->whereIn('course_id', $courseIds)
            ->get();
        $allRooms = Room::all();

        $domain = [];

        foreach ($courses as $course) {
            $types = explode(',', (string) $course->course_type);
            $qualified = $course->qualifiedInstructors;

            foreach ($types as $type) {
                $domain[$course->course_id][$type] = [];
                $level = $courseLevels[$course->course_id] ?? null;

                $rooms = $allRooms->filter(
                    fn (Room $room) => $this->roomFilter->isEligible(
                        $type,
                        $room->room_type,
                        $room->room_capacity,
                    ),
                );

                $prefix = $this->roomFilter->instructorIdPrefix($type);
                $instructors = $qualified->filter(
                    fn ($instructor) => str_starts_with($instructor->instructor_id, $prefix),
                );

                $domain[$course->course_id][$type] = $this->buildValues($slots, $rooms, $instructors, $level);
            }
        }

        return $domain;
    }

    /**
     * @param  array<int, string>  $slots
     * @param  iterable<int, Room>  $rooms
     * @param  iterable<int, \App\Models\Instructor>  $instructors
     * @return array<int, array{slot: string, room_id: string, instructor_id: string|null, level: int|null}>
     */
    private function buildValues(array $slots, iterable $rooms, iterable $instructors, ?int $level): array
    {
        $values = [];
        $hasInstructor = $instructors->isNotEmpty();

        foreach ($slots as $slot) {
            foreach ($rooms as $room) {
                if ($hasInstructor) {
                    foreach ($instructors as $instructor) {
                        $values[] = [
                            'slot' => $slot,
                            'room_id' => $room->room_id,
                            'instructor_id' => $instructor->instructor_id,
                            'level' => $level,
                        ];
                    }
                } else {
                    // Legacy fallback: session without a qualified instructor.
                    $values[] = [
                        'slot' => $slot,
                        'room_id' => $room->room_id,
                        'instructor_id' => null,
                        'level' => $level,
                    ];
                }
            }
        }

        return $values;
    }
}
