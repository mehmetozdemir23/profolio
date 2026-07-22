<?php

declare(strict_types=1);

use App\LessonStatus;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->travelTo('2026-05-13 10:00:00');
});

it('lists today lessons', function (): void {
    $student = Student::factory()->for($this->user)->create();

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-13 14:00:00',
        'ends_at' => '2026-05-13 15:00:00',
    ]);

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-14 14:00:00',
        'ends_at' => '2026-05-14 15:00:00',
    ]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonStructure([
            'data' => ['lessons', 'week_count', 'active_students', 'recent_reports'],
        ])
        ->assertJsonCount(1, 'data.lessons');
});

it('counts the lessons of the current week', function (): void {
    $student = Student::factory()->for($this->user)->create();

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-11 09:00:00',
        'ends_at' => '2026-05-11 10:00:00',
    ]);

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-17 18:00:00',
        'ends_at' => '2026-05-17 19:00:00',
    ]);

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-18 09:00:00',
        'ends_at' => '2026-05-18 10:00:00',
    ]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.week_count', 2);
});

it('counts students with an upcoming scheduled lesson', function (): void {
    $active = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($active)->create([
        'starts_at' => '2026-05-20 10:00:00',
        'ends_at' => '2026-05-20 11:00:00',
    ]);

    $pastOnly = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($pastOnly)->create([
        'starts_at' => '2026-05-01 10:00:00',
        'ends_at' => '2026-05-01 11:00:00',
    ]);

    $cancelled = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($cancelled)->create([
        'starts_at' => '2026-05-21 10:00:00',
        'ends_at' => '2026-05-21 11:00:00',
        'status' => LessonStatus::CANCELLED,
    ]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.active_students', 1);
});

it('lists past lessons with notes as recent reports, most recent first', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $older = Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-08 10:00:00',
        'ends_at' => '2026-05-08 11:00:00',
        'notes' => 'Bilan A',
    ]);

    $recent = Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-12 10:00:00',
        'ends_at' => '2026-05-12 11:00:00',
        'notes' => 'Bilan B',
    ]);

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-09 10:00:00',
        'ends_at' => '2026-05-09 11:00:00',
        'notes' => null,
    ]);

    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-20 10:00:00',
        'ends_at' => '2026-05-20 11:00:00',
        'notes' => 'Prépa',
    ]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonCount(2, 'data.recent_reports')
        ->assertJsonPath('data.recent_reports.0.id', $recent->id)
        ->assertJsonPath('data.recent_reports.1.id', $older->id);
});

it('only includes the authenticated user data', function (): void {
    $otherStudent = Student::factory()->for(User::factory())->create();

    Lesson::factory()->for($otherStudent)->create([
        'starts_at' => '2026-05-13 14:00:00',
        'ends_at' => '2026-05-13 15:00:00',
        'notes' => 'Bilan',
    ]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonCount(0, 'data.lessons')
        ->assertJsonPath('data.week_count', 0)
        ->assertJsonPath('data.active_students', 0)
        ->assertJsonCount(0, 'data.recent_reports');
});
