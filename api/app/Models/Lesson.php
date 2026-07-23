<?php

declare(strict_types=1);

namespace App\Models;

use App\LessonStatus;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Override;

class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => LessonStatus::SCHEDULED->value,
    ];

    protected $fillable = [
        'student_id',
        'starts_at',
        'ends_at',
        'notes',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => LessonStatus::class,
        ];
    }

    #[Override]
    protected static function booted(): void
    {
        static::updating(function (self $lesson): void {
            if (! $lesson->isDirty('status')) {
                return;
            }

            $from = $lesson->getOriginal('status');

            if (! $from->canTransitionTo($lesson->status)) {
                throw ValidationException::withMessages([
                    'status' => "Transition de statut invalide : {$from->value} → {$lesson->status->value}.",
                ]);
            }
        });

        static::deleting(function (self $lesson): void {
            $lesson->assignments()->delete();
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * Enregistre le cours après avoir vérifié que son créneau est libre.
     *
     * @throws ValidationException
     */
    public function saveInAvailableSlot(): void
    {
        $conflict = $this->isDirty(['starts_at', 'ends_at'])
            && $this->status !== LessonStatus::CANCELLED
            && static::query()
                ->where('student_id', $this->student_id)
                ->where('status', '!=', LessonStatus::CANCELLED->value)
                ->when($this->exists, fn (Builder $query): Builder => $query->whereKeyNot($this->getKey()))
                ->where('starts_at', '<', $this->ends_at)
                ->where('ends_at', '>', $this->starts_at)
                ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'starts_at' => 'Ce créneau chevauche un autre cours de cet élève.',
            ]);
        }

        $this->save();
    }
}
