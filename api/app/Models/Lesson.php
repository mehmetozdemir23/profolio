<?php

declare(strict_types=1);

namespace App\Models;

use App\LessonStatus;
use Carbon\CarbonInterface;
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
     * Get the attributes that should be cast.
     *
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
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): Builder
    {
        return $query->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }
}
