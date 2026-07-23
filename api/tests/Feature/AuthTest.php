<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    $this->withHeader('Origin', 'http://localhost');
});

it('logs a user in', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email);

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertJsonValidationErrors('email');

    $this->assertGuest();
});

it('requires an email and a password to log in', function (): void {
    $this->postJson('/api/login')->assertJsonValidationErrors(['email', 'password']);
});

it('never exposes the password hash', function (): void {
    $user = User::factory()->create();

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    expect($response->json('data'))->toHaveKeys(['id', 'first_name', 'last_name', 'email'])
        ->and($response->json('data'))->not->toHaveKey('password');
});

it('logs a user out', function (): void {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/logout')->assertNoContent();

    $this->assertGuest('web');
});

it('rejects a logout from a guest', function (): void {
    $this->postJson('/api/logout')->assertUnauthorized();
});

it('returns the authenticated user', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.first_name', $user->first_name)
        ->assertJsonPath('data.last_name', $user->last_name)
        ->assertJsonPath('data.email', $user->email);
});

it('rejects an unauthenticated request', function (): void {
    $this->getJson('/api/user')->assertUnauthorized();
});
