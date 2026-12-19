<?php

namespace Database\Factories;

use App\Models\Instructor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instructor>
 */
class InstructorFactory extends Factory
{
    protected $model = Instructor::class;

    public function definition(): array
    {
        return [
            'instructor_id' => 'PROF'.$this->faker->unique()->numberBetween(100, 999),
            'instructor_name' => $this->faker->name(),
            'preferred_slots' => null,
        ];
    }

    public function professor(): static
    {
        return $this->state(fn () => [
            'instructor_id' => 'PROF'.$this->faker->unique()->numberBetween(100, 999),
        ]);
    }

    public function assistant(): static
    {
        return $this->state(fn () => [
            'instructor_id' => 'AP'.$this->faker->unique()->numberBetween(100, 999),
        ]);
    }
}
