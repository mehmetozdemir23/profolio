<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Grade;
use Illuminate\Database\Seeder;

class GradeSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['6ème', '5ème', '4ème', '3ème', '2nde', '1ère', 'Terminale'];

        foreach ($names as $index => $name) {
            Grade::query()->firstOrCreate(['name' => $name], ['order' => $index + 1]);
        }
    }
}
