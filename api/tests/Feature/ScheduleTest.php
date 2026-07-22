<?php

declare(strict_types=1);

use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('lists the lessons of all the user\'s students', function (): void {
    $studentA = Student::factory()->for($this->user)->create();
    $studentB = Student::factory()->for($this->user)->create();

    Lesson::factory()->for($studentA)->count(2)->create();
    Lesson::factory()->for($studentB)->create();

    $this->getJson('/api/lessons')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'starts_at',
                    'ends_at',
                    'notes',
                    'status',
                    'student' => ['id', 'first_name', 'last_name', 'subject', 'grade'],
                ],
            ],
        ]);
});

it('excludes lessons that belong to another user', function (): void {
    $mine = Student::factory()->for($this->user)->create();
    Lesson::factory()->for($mine)->create();

    $other = Student::factory()->for(User::factory())->create();
    Lesson::factory()->for($other)->create();

    $this->getJson('/api/lessons')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('orders lessons chronologically by default', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $second = Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-02 10:00:00',
        'ends_at' => '2026-05-02 11:00:00',
    ]);
    $first = Lesson::factory()->for($student)->create([
        'starts_at' => '2026-05-01 10:00:00',
        'ends_at' => '2026-05-01 11:00:00',
    ]);

    $this->getJson('/api/lessons')
        ->assertOk()
        ->assertJsonPath('data.0.id', $first->id)
        ->assertJsonPath('data.1.id', $second->id);
});

it('filters lessons within a date range', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $inside = Lesson::factory()->for($student)->create([
        'starts_at' => '2026-03-10 10:00:00',
        'ends_at' => '2026-03-10 11:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-02-01 10:00:00',
        'ends_at' => '2026-02-01 11:00:00',
    ]);
    Lesson::factory()->for($student)->create([
        'starts_at' => '2026-04-01 10:00:00',
        'ends_at' => '2026-04-01 11:00:00',
    ]);

    $this->getJson('/api/lessons?from=2026-03-01&to=2026-03-31')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inside->id);
});

it('searches lessons by report content', function (): void {
    $student = Student::factory()->for($this->user)->create();

    $match = Lesson::factory()->for($student)->create([
        'notes' => 'Révision des équations du second degré',
    ]);
    Lesson::factory()->for($student)->create([
        'notes' => 'Lecture de texte',
    ]);
    Lesson::factory()->for($student)->create([
        'notes' => null,
    ]);

    $this->getJson('/api/lessons?search=équations')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $match->id);
});

it('returns only upcoming lessons ordered chronologically', function (): void {
    $student = Student::factory()->for($this->user)->create();

    Lesson::factory()->for($student)->create([
        'starts_at' => now()->subWeek(),
        'ends_at' => now()->subWeek()->addHour(),
    ]);
    $soon = Lesson::factory()->for($student)->create([
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
    ]);
    $later = Lesson::factory()->for($student)->create([
        'starts_at' => now()->addWeek(),
        'ends_at' => now()->addWeek()->addHour(),
    ]);

    $this->getJson('/api/lessons?filter=upcoming')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $soon->id)
        ->assertJsonPath('data.1.id', $later->id);
});

it('returns only past lessons ordered from the most recent', function (): void {
    $student = Student::factory()->for($this->user)->create();

    Lesson::factory()->for($student)->create([
        'starts_at' => now()->addWeek(),
        'ends_at' => now()->addWeek()->addHour(),
    ]);
    $old = Lesson::factory()->for($student)->create([
        'starts_at' => now()->subWeek(),
        'ends_at' => now()->subWeek()->addHour(),
    ]);
    $recent = Lesson::factory()->for($student)->create([
        'starts_at' => now()->subDay(),
        'ends_at' => now()->subDay()->addHour(),
    ]);

    $this->getJson('/api/lessons?filter=past')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $recent->id)
        ->assertJsonPath('data.1.id', $old->id);
});

it('rejects an invalid filter value', function (): void {
    $this->getJson('/api/lessons?filter=whatever')
        ->assertUnprocessable()
        ->assertInvalid(['filter']);
});

it('rejects a malformed date', function (): void {
    $this->getJson('/api/lessons?from=not-a-date')
        ->assertUnprocessable()
        ->assertInvalid(['from']);
});

it('rejects a to date earlier than from', function (): void {
    $this->getJson('/api/lessons?from=2026-03-10&to=2026-03-01')
        ->assertUnprocessable()
        ->assertInvalid(['to']);
});
