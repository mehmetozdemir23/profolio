<?php

declare(strict_types=1);

use App\LessonStatus;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('schedules a lesson for a student', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $this->postJson("/api/students/{$student->id}/lessons", [
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
        'notes' => 'This is a test lesson.',
    ])->assertCreated();

    expect($student->lessons()->count())->toBe(1);
});

it('rejects a lesson that overlaps another one of the same student', function (): void {
    $student = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);

    $this->postJson("/api/students/{$student->id}/lessons", [
        'starts_at' => '2024-06-15 10:30:00',
        'ends_at' => '2024-06-15 11:30:00',
    ])
        ->assertUnprocessable()
        ->assertInvalid(['starts_at']);

    expect($student->lessons()->count())->toBe(1);
});

it('ignores cancelled lessons when scheduling a new one', function (): void {
    $student = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
        'status' => LessonStatus::CANCELLED->value,
    ]);

    $this->postJson("/api/students/{$student->id}/lessons", [
        'starts_at' => '2024-06-15 10:30:00',
        'ends_at' => '2024-06-15 11:30:00',
    ])->assertCreated();

    expect($student->lessons()->count())->toBe(2);
});

it('schedules a lesson overlapping another student\'s lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $other = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($other)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);

    $this->postJson("/api/students/{$student->id}/lessons", [
        'starts_at' => '2024-06-15 10:30:00',
        'ends_at' => '2024-06-15 11:30:00',
    ])->assertCreated();

    expect($student->lessons()->count())->toBe(1);
});

it('modifies a lesson for a student', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create();

    $this->patchJson("/api/lessons/{$lesson->id}", [
        'starts_at' => '2024-06-15 12:00:00',
        'ends_at' => '2024-06-15 13:00:00',
        'notes' => 'Updated lesson notes.',
    ])->assertOk();

    $lesson->refresh();
    expect($lesson->starts_at->toDateTimeString())->toBe('2024-06-15 12:00:00');
    expect($lesson->ends_at->toDateTimeString())->toBe('2024-06-15 13:00:00');
    expect($lesson->notes)->toBe('Updated lesson notes.');
});

it('rejects an update that overlaps another lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 12:00:00',
        'ends_at' => '2024-06-15 13:00:00',
    ]);

    $this->patchJson("/api/lessons/{$lesson->id}", [
        'starts_at' => '2024-06-15 12:30:00',
        'ends_at' => '2024-06-15 13:30:00',
    ])
        ->assertUnprocessable()
        ->assertInvalid(['starts_at']);

    expect($lesson->fresh()->starts_at->toDateTimeString())->toBe('2024-06-15 10:00:00');
});

it('transitions a scheduled lesson to an allowed status', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create();

    $this->patchJson("/api/lessons/{$lesson->id}", [
        'status' => LessonStatus::COMPLETED->value,
    ])->assertOk();

    $lesson->refresh();
    expect($lesson->status)->toBe(LessonStatus::COMPLETED);
});

it('rejects an illegal status transition', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'status' => LessonStatus::COMPLETED->value,
    ]);

    $this->patchJson("/api/lessons/{$lesson->id}", [
        'status' => LessonStatus::SCHEDULED->value,
    ])
        ->assertUnprocessable()
        ->assertInvalid(['status']);

    $lesson->refresh();
    expect($lesson->status)->toBe(LessonStatus::COMPLETED);
});

it('adds notes to a lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create();

    $this->patchJson("/api/lessons/{$lesson->id}", [
        'notes' => 'This is a note for the lesson.',
    ])->assertOk();

    $lesson->refresh();
    expect($lesson->notes)->toBe('This is a note for the lesson.');
});

it('creates an assignment for a lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create();

    $this->postJson("/api/lessons/{$lesson->id}/assignments", [
        'description' => 'Complete exercises 1 to 10.',
        'due_at' => '2024-06-20',
    ])->assertCreated();

    expect($lesson->assignments()->count())->toBe(1);
});

it('renews a lesson for the next week', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);

    $this->postJson("/api/lessons/{$lesson->id}/renew")->assertCreated();

    expect($student->lessons()->count())->toBe(2);

    $next = $student->lessons()->latest('id')->first();
    expect($next->starts_at->toDateTimeString())->toBe('2024-06-22 10:00:00');
    expect($next->ends_at->toDateTimeString())->toBe('2024-06-22 11:00:00');
    expect($next->notes)->toBeNull();
    expect($next->status)->toBe(LessonStatus::SCHEDULED);
});

it('rejects a renewal that overlaps an existing lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-22 10:30:00',
        'ends_at' => '2024-06-22 11:30:00',
    ]);

    $this->postJson("/api/lessons/{$lesson->id}/renew")
        ->assertUnprocessable()
        ->assertInvalid(['starts_at']);

    expect($student->lessons()->count())->toBe(2);
});

it('reschedules a lesson while preserving its duration', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:30:00',
    ]);

    $this->patchJson("/api/lessons/{$lesson->id}/reschedule", [
        'starts_at' => '2024-06-18 14:00:00',
    ])->assertOk();

    $lesson->refresh();
    expect($lesson->starts_at->toDateTimeString())->toBe('2024-06-18 14:00:00');
    expect($lesson->ends_at->toDateTimeString())->toBe('2024-06-18 15:30:00');
});

it('rejects a reschedule that overlaps another lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 12:00:00',
        'ends_at' => '2024-06-15 13:00:00',
    ]);

    $this->patchJson("/api/lessons/{$lesson->id}/reschedule", [
        'starts_at' => '2024-06-15 12:30:00',
    ])
        ->assertUnprocessable()
        ->assertInvalid(['starts_at']);

    expect($lesson->fresh()->starts_at->toDateTimeString())->toBe('2024-06-15 10:00:00');
});

it('allows rescheduling back to back with another lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 08:00:00',
        'ends_at' => '2024-06-15 09:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 12:00:00',
        'ends_at' => '2024-06-15 13:00:00',
    ]);

    // The moved lesson ends exactly when the next one starts: no overlap.
    $this->patchJson("/api/lessons/{$lesson->id}/reschedule", [
        'starts_at' => '2024-06-15 11:00:00',
    ])->assertOk();

    expect($lesson->fresh()->ends_at->toDateTimeString())->toBe('2024-06-15 12:00:00');
});

it('ignores cancelled lessons when detecting a reschedule conflict', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 12:00:00',
        'ends_at' => '2024-06-15 13:00:00',
        'status' => LessonStatus::CANCELLED->value,
    ]);

    $this->patchJson("/api/lessons/{$lesson->id}/reschedule", [
        'starts_at' => '2024-06-15 12:30:00',
    ])->assertOk();

    expect($lesson->fresh()->starts_at->toDateTimeString())->toBe('2024-06-15 12:30:00');
});

it('requires a start time to reschedule a lesson', function (): void {
    $student = Student::factory()->for($this->user)->create();
    $lesson = Lesson::factory()->for($student)->create();

    $this->patchJson("/api/lessons/{$lesson->id}/reschedule", [])
        ->assertUnprocessable()
        ->assertInvalid(['starts_at']);
});

it('forbids rescheduling another user\'s lesson', function (): void {
    $student = Student::factory()->for(User::factory())->create();
    $lesson = Lesson::factory()->for($student)->create([
        'starts_at' => '2024-06-15 10:00:00',
        'ends_at' => '2024-06-15 11:00:00',
    ]);

    $this->patchJson("/api/lessons/{$lesson->id}/reschedule", [
        'starts_at' => '2024-06-16 10:00:00',
    ])->assertForbidden();

    expect($lesson->fresh()->starts_at->toDateTimeString())->toBe('2024-06-15 10:00:00');
});
