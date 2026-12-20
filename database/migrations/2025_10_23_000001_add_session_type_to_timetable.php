<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('timetable', 'session_type')) {
            Schema::table('timetable', function (Blueprint $table) {
                $table->string('session_type')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('timetable', 'session_type')) {
            Schema::table('timetable', function (Blueprint $table) {
                $table->dropColumn('session_type');
            });
        }
    }
};
