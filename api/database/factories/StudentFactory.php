<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Grade;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'subject' => fake()->word(),
            'grade_id' => Grade::query()->inRandomOrder()->value('id') ?? Grade::factory(),
        ];
    }
}
