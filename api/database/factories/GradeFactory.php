<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $names = ['6ème', '5ème', '4ème', '3ème', '2nde', '1ère', 'Terminale'];

        $index = fake()->randomKey($names);

        return [
            'name' => $names[$index],
            'order' => $index + 1,
        ];
    }
}
