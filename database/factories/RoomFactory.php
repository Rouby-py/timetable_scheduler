<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'room_id' => 'R'.$this->faker->unique()->numberBetween(100, 999),
            'room_type' => 'Classroom',
            'room_capacity' => 30,
        ];
    }

    public function largeClassroom(int $capacity = 50): static
    {
        return $this->state(fn () => [
            'room_type' => 'Classroom',
            'room_capacity' => $capacity,
        ]);
    }

    public function smallClassroom(int $capacity = 25): static
    {
        return $this->state(fn () => [
            'room_type' => 'Classroom',
            'room_capacity' => $capacity,
        ]);
    }

    public function lab(string $roomType = 'ComputerLab', ?int $capacity = 25): static
    {
        return $this->state(fn () => [
            'room_type' => $roomType,
            'room_capacity' => $capacity,
        ]);
    }
}
