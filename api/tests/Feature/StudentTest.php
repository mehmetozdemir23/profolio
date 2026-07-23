<?php

declare(strict_types=1);

use App\Models\Assignment;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('lists all students', function (): void {
    Student::factory()->for($this->user)->count(3)->create();

    $this->getJson('/api/students')
        ->assertOk()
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

    $this->postJson('/api/students', $studentData)->assertCreated();

    expect($this->user->students()->count())->toBe(1);
});

it('updates an existing student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $this->patchJson("/api/students/{$student->id}", [
        'first_name' => 'UpdatedFirstName',
        'last_name' => 'UpdatedLastName',
        'subject' => 'UpdatedSubject',
        'grade_id' => $student->grade_id,
    ])->assertOk();

    $student->refresh();
    expect($student->first_name)->toBe('UpdatedFirstName');
    expect($student->last_name)->toBe('UpdatedLastName');
    expect($student->subject)->toBe('UpdatedSubject');
});

it('deletes an existing student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $this->deleteJson("/api/students/{$student->id}")->assertNoContent();

    expect(Student::find($student->id))->toBeNull();
});

it('deletes the lessons and assignments of a deleted student', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create();
    $assignment = $lesson->assignments()->create([
        'description' => 'Complete exercises 1 to 10.',
        'due_at' => '2024-06-20',
    ]);

    $this->deleteJson("/api/students/{$student->id}")->assertNoContent();

    expect(Lesson::find($lesson->id))->toBeNull();
    expect(Assignment::find($assignment->id))->toBeNull();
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

    $this->getJson('/api/students?search=John')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment([
            'id' => $john->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
});

it('shows a specific student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $this->getJson("/api/students/{$student->id}")
        ->assertOk()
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

    $this->getJson("/api/students/{$student->id}/lessons")
        ->assertOk()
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
        ->assertUnprocessable()
        ->assertInvalid(['first_name', 'last_name', 'subject', 'grade_id']);
});

it('rejects a non-existent grade when creating a student', function (): void {
    $this->postJson('/api/students', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'subject' => 'Math',
        'grade_id' => 9999,
    ])
        ->assertUnprocessable()
        ->assertInvalid(['grade_id']);
});
