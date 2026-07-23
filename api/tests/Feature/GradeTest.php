<?php

declare(strict_types=1);

use App\Models\User;

it('lists the grades ordered from the lowest level to the highest', function (): void {
    $this->actingAs(User::factory()->create());

    $response = $this->getJson('/api/grades')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                ],
            ],
        ]);

    expect($response->json('data.*.name'))
        ->toBe(['6ème', '5ème', '4ème', '3ème', '2nde', '1ère', 'Terminale']);
});

it('rejects an unauthenticated request', function (): void {
    $this->getJson('/api/grades')->assertUnauthorized();
});
