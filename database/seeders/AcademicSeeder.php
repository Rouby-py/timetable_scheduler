<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/academic_dataset.json');
        $dataset = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($dataset): void {
            DB::table('timetable')->delete();
            DB::table('qualified_courses')->delete();
            DB::table('courses')->delete();
            DB::table('instructors')->delete();
            DB::table('rooms')->delete();

            foreach (array_chunk($dataset['courses'], 50) as $chunk) {
                DB::table('courses')->insert($chunk);
            }

            foreach (array_chunk($dataset['instructors'], 50) as $chunk) {
                DB::table('instructors')->insert($chunk);
            }

            foreach (array_chunk($dataset['rooms'], 50) as $chunk) {
                DB::table('rooms')->insert($chunk);
            }

            foreach (array_chunk($dataset['qualified_courses'], 50) as $chunk) {
                DB::table('qualified_courses')->insert($chunk);
            }

            foreach (array_chunk($dataset['timetable_placeholders'], 50) as $chunk) {
                DB::table('timetable')->insert($chunk);
            }
        });
    }
}
