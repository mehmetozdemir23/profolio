<?php

declare(strict_types=1);

namespace App;

enum LessonStatus: string
{
    case SCHEDULED = 'scheduled';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';

    /**
     * Statuts accessibles depuis l'état courant.
     *
     * @return array<int, self>
     */
    public function transitionsTo(): array
    {
        return match ($this) {
            self::SCHEDULED => [self::CANCELLED, self::COMPLETED],
            self::CANCELLED, self::COMPLETED => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->transitionsTo(), true);
    }
}
