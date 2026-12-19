<?php

namespace App\Http\Controllers;

use App\Models\Timetable;
use App\Services\Timetable\DomainBuilder;
use App\Services\Timetable\TimetablePersister;
use App\Services\Timetable\TimetableSolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    /** Weekly time slots: Sunday–Thursday, four blocks per day (REQ-02). */
    private const SLOTS = [
        'Sunday-09:00-10:30',
        'Sunday-10:45-12:15',
        'Sunday-12:30-14:00',
        'Sunday-14:15-15:45',
        'Monday-09:00-10:30',
        'Monday-10:45-12:15',
        'Monday-12:30-14:00',
        'Monday-14:15-15:45',
        'Tuesday-09:00-10:30',
        'Tuesday-10:45-12:15',
        'Tuesday-12:30-14:00',
        'Tuesday-14:15-15:45',
        'Wednesday-09:00-10:30',
        'Wednesday-10:45-12:15',
        'Wednesday-12:30-14:00',
        'Wednesday-14:15-15:45',
        'Thursday-09:00-10:30',
        'Thursday-10:45-12:15',
        'Thursday-12:30-14:00',
        'Thursday-14:15-15:45',
    ];

    /** Level of each course handled by the solver. */
    private const COURSE_LEVELS = [
        'CSC111' => 1,
        'ECE111' => 1,
        'LRA101' => 1,
        'LRA103' => 1,
        'LRA104' => 1,
        'LRA105' => 1,
        'LRA401' => 1,
        'MTH111' => 1,
        'PHY113' => 1,
        'CNC111' => 2,
        'CSC211' => 2,
        'CSE214' => 2,
        'LRA306' => 2,
        'LRA403' => 2,
        'MTH212' => 2,
        'ACM215' => 2,
        'CSC114' => 2,
    ];

    public function __construct(
        private readonly DomainBuilder $domainBuilder,
        private readonly TimetableSolver $solver,
        private readonly TimetablePersister $persister,
    ) {}

    public function generateTimetable(): JsonResponse
    {
        $startTime = microtime(true);

        $domain = $this->domainBuilder->build(array_keys(self::COURSE_LEVELS), self::SLOTS, self::COURSE_LEVELS);

        $variables = [];
        foreach ($domain as $courseId => $types) {
            foreach ($types as $type => $values) {
                $variables[] = ['course_id' => $courseId, 'type' => $type];
            }
        }

        $assignment = $this->solver->solve($domain, $variables);
        $executionTime = round(microtime(true) - $startTime, 2);

        if ($assignment !== null) {
            $this->persister->persist($assignment, self::COURSE_LEVELS);

            return response()->json([
                'success' => true,
                'message' => 'Timetable generated successfully',
                'execution_time' => $executionTime.'s',
                'statistics' => $this->solver->statistics(),
                'assignments' => count($assignment),
                'data' => $assignment,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No solution found',
            'execution_time' => $executionTime.'s',
            'statistics' => $this->solver->statistics(),
        ]);
    }

    /**
     * Return the persisted timetable, optionally filtered by level (REQ-11).
     */
    public function getAssignment(Request $request): JsonResponse
    {
        $level = $request->query('level');

        if ($level !== null) {
            if (! is_string($level) || ! ctype_digit($level) || (int) $level < 1 || (int) $level > 4) {
                return response()->json([
                    'success' => false,
                    'message' => 'The level filter must be an integer between 1 and 4.',
                ], 422);
            }

            $level = (int) $level;
        }

        $rows = Timetable::query()
            ->whereNotNull('course_id')
            ->when($level !== null, fn ($query) => $query->where('level', (string) $level))
            ->get();

        $data = [];
        foreach ($rows as $row) {
            $type = $row->session_type ?? 'Lecture';
            $data[$row->course_id][$type] = [
                'slot' => $row->day.'-'.$row->start_time.'-'.$row->end_time,
                'room_id' => $row->room_id,
                'instructor_id' => $row->instructor_id,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Timetable retrieved successfully',
            'execution_time' => '0s',
            'statistics' => [
                'backtracks' => 0,
                'consistency_checks' => 0,
                'forward_checks' => 0,
            ],
            'assignments' => count($data),
            'data' => $data,
        ]);
    }
}
