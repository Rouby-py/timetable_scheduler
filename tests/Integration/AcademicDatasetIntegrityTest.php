<?php

use Database\Seeders\AcademicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/*
 * Data-integrity checks on the academic dataset (risk R9).
 */

it('seeds a dataset with no orphaned qualified_courses rows', function () {
    $this->seed(AcademicSeeder::class);

    $orphans = DB::table('qualified_courses as qc')
        ->leftJoin('courses as c', 'c.course_id', '=', 'qc.course_id')
        ->leftJoin('instructors as i', 'i.instructor_id', '=', 'qc.instructor_id')
        ->where(fn ($query) => $query->whereNull('c.course_id')->orWhereNull('i.instructor_id'))
        ->count();

    expect($orphans)->toBe(0);
});

it('seeds timetable rows whose course and room references exist', function () {
    $this->seed(AcademicSeeder::class);

    $badCourse = DB::table('timetable as t')
        ->leftJoin('courses as c', 'c.course_id', '=', 't.course_id')
        ->whereNotNull('t.course_id')
        ->whereNull('c.course_id')
        ->count();

    $badRoom = DB::table('timetable as t')
        ->leftJoin('rooms as r', 'r.room_id', '=', 't.room_id')
        ->whereNotNull('t.room_id')
        ->whereNull('r.room_id')
        ->count();

    expect($badCourse)->toBe(0)
        ->and($badRoom)->toBe(0);
});

it('loads the full academic dataset', function () {
    $this->seed(AcademicSeeder::class);

    expect(DB::table('courses')->count())->toBe(165)
        ->and(DB::table('instructors')->count())->toBe(55)
        ->and(DB::table('rooms')->count())->toBe(132)
        ->and(DB::table('qualified_courses')->count())->toBeGreaterThan(0);
});
