<?php

use Database\Seeders\AcademicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('characterizes GET /generate-timetable response shape before refactoring', function () {
    $this->seed(AcademicSeeder::class);

    $response = $this->getJson('/generate-timetable')->assertOk();

    $response->assertJsonStructure([
        'success',
        'message',
        'execution_time',
        'statistics' => [
            'backtracks',
            'consistency_checks',
            'forward_checks',
        ],
        'assignments',
        'data',
    ]);

    expect($response->json('success'))->toBeTrue();
    // Baseline behavior: original controller returns count($this->assignment) = 17 courses
    expect($response->json('assignments'))->toBe(17);

    $data = $response->json('data');
    expect($data)->toBeArray()->toHaveCount(17);

    // Every scheduled session carries slot, room_id, instructor_id keys
    $totalSessions = 0;
    foreach ($data as $courseId => $types) {
        expect($courseId)->toBeString();
        foreach ($types as $type => $assignment) {
            $totalSessions++;
            expect($type)->toBeIn(['Lecture', 'Tutorial', 'Lab']);
            expect($assignment)->toHaveKeys(['slot', 'room_id', 'instructor_id']);
        }
    }

    expect($totalSessions)->toBe(30);
});
