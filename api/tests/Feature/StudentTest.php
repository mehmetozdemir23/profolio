<?php

declare(strict_types=1);
use App\Models\Student;

it('lists all students', function (): void {
    Student::factory()->count(3)->create();

    $response = $this->getJson('/api/students');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'first_name',
                    'last_name',
                    'subject',
                    'level',
                ],
            ],
        ]);
});
