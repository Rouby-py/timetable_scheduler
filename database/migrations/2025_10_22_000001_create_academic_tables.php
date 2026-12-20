<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->string('course_id')->primary();
                $table->string('course_name');
                $table->integer('credits')->nullable();
                $table->string('course_type')->nullable();
            });
        }

        if (! Schema::hasTable('instructors')) {
            Schema::create('instructors', function (Blueprint $table) {
                $table->string('instructor_id')->primary();
                $table->string('instructor_name');
                $table->string('preferred_slots')->nullable();
            });
        }

        if (! Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table) {
                $table->string('room_id')->primary();
                $table->string('room_type');
                $table->integer('room_capacity')->nullable();
            });
        }

        if (! Schema::hasTable('qualified_courses')) {
            Schema::create('qualified_courses', function (Blueprint $table) {
                $table->string('instructor_id');
                $table->string('course_id');

                $table->foreign('instructor_id')
                    ->references('instructor_id')
                    ->on('instructors')
                    ->onDelete('cascade');

                $table->foreign('course_id')
                    ->references('course_id')
                    ->on('courses')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('timetable')) {
            // Matches the original schema.sql layout (fixed in a later defect-fix migration)
            Schema::create('timetable', function (Blueprint $table) {
                $table->text('id')->nullable();
                $table->text('day')->nullable();
                $table->text('start_time')->nullable();
                $table->text('end_time')->nullable();
                $table->text('level')->nullable();
                $table->string('room_id')->nullable();
                $table->string('course_id')->nullable();
                $table->string('instructor_id')->nullable();

                $table->foreign('instructor_id')
                    ->references('instructor_id')
                    ->on('instructors')
                    ->onDelete('cascade');

                $table->foreign('course_id')
                    ->references('course_id')
                    ->on('courses')
                    ->onDelete('cascade');

                $table->foreign('room_id')
                    ->references('room_id')
                    ->on('rooms')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable');
        Schema::dropIfExists('qualified_courses');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('instructors');
        Schema::dropIfExists('courses');
    }
};
