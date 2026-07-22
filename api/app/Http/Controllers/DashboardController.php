<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\DashboardResource;
use App\LessonStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): DashboardResource
    {
        $user = $request->user();
        $today = today();

        $with = [
            'student:id,first_name,last_name,subject,grade_id',
            'student.grade:id,name',
        ];

        return DashboardResource::make([
            'lessons' => $user->lessons()
                ->with($with)
                ->whereBetween('lessons.starts_at', [$today, $today->copy()->endOfDay()])
                ->orderBy('lessons.starts_at')
                ->get(),
            'recent_reports' => $user->lessons()
                ->with($with)
                ->whereNotNull('lessons.notes')
                ->where('lessons.starts_at', '<', now())
                ->orderByDesc('lessons.starts_at')
                ->limit(5)
                ->get(),
            'week_count' => $user->lessons()
                ->whereBetween('lessons.starts_at', [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()])
                ->count(),
            'active_students' => $user->students()
                ->whereHas('lessons', fn (Builder $query): Builder => $query
                    ->where('starts_at', '>=', now())
                    ->where('status', LessonStatus::SCHEDULED->value))
                ->count(),
        ]);
    }
}
