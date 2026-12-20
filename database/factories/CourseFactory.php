<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'course_id' => strtoupper($this->faker->unique()->lexify('???')).$this->faker->numberBetween(100, 499),
            'course_name' => $this->faker->words(3, true),
            'credits' => $this->faker->randomElement([1, 2, 3]),
            'course_type' => $this->faker->randomElement([
                'Lecture',
                'Lecture,Tutorial',
                'Lecture,Lab',
                'Lecture,Tutorial,Lab',
            ]),
        ];
    }
}
