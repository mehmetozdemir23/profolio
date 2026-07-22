<?php

declare(strict_types=1);
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('lists all students', function (): void {
    Student::factory()->for($this->user)->count(3)->create();

    $response = $this->getJson('/api/students');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'first_name',
                    'last_name',
                    'subject',
                    'grade',
                ],
            ],
        ]);
});

it('creates a new student', function (): void {
    $studentData = Student::factory()->for($this->user)->make()->toArray();

    $response = $this->postJson('/api/students', $studentData);

    $response->assertStatus(201);

    $student = Student::find($response->json('data.id'));
    expect($student)->not()->toBeNull();
});

it('updates an existing student', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $updatedData = [
        'first_name' => 'UpdatedFirstName',
        'last_name' => 'UpdatedLastName',
        'subject' => 'UpdatedSubject',
        'grade_id' => $student->grade_id,
    ];

    $response = $this->patchJson("/api/students/{$student->id}", $updatedData);

    $response->assertStatus(200);

    $student->refresh();
    expect($student->first_name)->toBe('UpdatedFirstName');
    expect($student->last_name)->toBe('UpdatedLastName');
    expect($student->subject)->toBe('UpdatedSubject');
});

it('deletes an existing student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $response = $this->deleteJson("/api/students/{$student->id}");

    $response->assertStatus(204);

    expect(Student::find($student->id))->toBeNull();
});

it('searches students by first name or last name', function (): void {
    $john = Student::factory()
        ->for($this->user)
        ->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

    Student::factory()
        ->for($this->user)
        ->create([
            'first_name' => 'Jane',
            'last_name' => 'Smith',
        ]);

    $response = $this->getJson('/api/students?search=John');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment([
            'id' => $john->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
});

it('shows a specific student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $response = $this->getJson("/api/students/{$student->id}");

    $response->assertStatus(200)
        ->assertJson([
            'data' => [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'subject' => $student->subject,
                'grade' => $student->grade->name,
            ],
        ]);
});

it('shows the lesson history of a student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    Lesson::factory()->for($student)->count(3)->create();

    $response = $this->getJson("/api/students/{$student->id}/lessons");

    $response->assertStatus(200)
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'starts_at',
                    'ends_at',
                    'notes',
                ],
            ],
        ]);
});

it('forbids viewing another user\'s student', function (): void {
    $student = Student::factory()->for(User::factory())->create();

    $this->getJson("/api/students/{$student->id}")
        ->assertForbidden();
});

it('forbids updating another user\'s student', function (): void {
    $student = Student::factory()->for(User::factory())->create();

    $this->patchJson("/api/students/{$student->id}", ['first_name' => 'Hacked'])
        ->assertForbidden();

    expect($student->fresh()->first_name)->not()->toBe('Hacked');
});

it('forbids deleting another user\'s student', function (): void {
    $student = Student::factory()->for(User::factory())->create();

    $this->deleteJson("/api/students/{$student->id}")
        ->assertForbidden();

    expect(Student::find($student->id))->not()->toBeNull();
});

it('forbids viewing another user\'s student lessons', function (): void {
    $student = Student::factory()->for(User::factory())->create();

    $this->getJson("/api/students/{$student->id}/lessons")
        ->assertForbidden();
});

it('authorizes before validating on update', function (): void {
    $student = Student::factory()->for(User::factory())->create();

    $this->patchJson("/api/students/{$student->id}", ['grade_id' => 99999])
        ->assertForbidden();
});

it('validates required fields when creating a student', function (): void {
    $this->postJson('/api/students', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['first_name', 'last_name', 'subject', 'grade_id']);
});

it('rejects a non-existent grade when creating a student', function (): void {
    $this->postJson('/api/students', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'subject' => 'Math',
        'grade_id' => 9999,
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['grade_id']);
});
