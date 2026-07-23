<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\IndexLessonRequest;
use App\Http\Requests\RescheduleLessonRequest;
use App\Http\Requests\StoreLessonRequest;
use App\Http\Requests\UpdateLessonRequest;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LessonController extends Controller
{
    public function index(IndexLessonRequest $request): AnonymousResourceCollection
    {
        $filter = $request->input('filter');

        $lessons = $request->user()->lessons()
            ->with([
                'student:id,first_name,last_name,subject,grade_id',
                'student.grade:id,name',
            ])
            ->when(
                $request->filled('from'),
                fn (Builder $query): Builder => $query->where('lessons.starts_at', '>=', $request->date('from')),
            )
            ->when(
                $request->filled('to'),
                fn (Builder $query): Builder => $query->where('lessons.starts_at', '<=', $request->date('to')),
            )
            ->when(
                $request->filled('search'),
                fn (Builder $query): Builder => $query->where('lessons.notes', 'like', "%{$request->search}%"),
            )
            ->when(
                $filter === 'upcoming',
                fn (Builder $query): Builder => $query->where('lessons.starts_at', '>=', now()),
            )
            ->when(
                $filter === 'past',
                fn (Builder $query): Builder => $query->where('lessons.starts_at', '<', now()),
            )
            ->orderBy('lessons.starts_at', $filter === 'past' ? 'desc' : 'asc')
            ->get();

        return LessonResource::collection($lessons);
    }

    public function store(StoreLessonRequest $request, Student $student): JsonResponse
    {
        $lesson = $student->lessons()->make($request->validated());
        $lesson->saveInAvailableSlot();

        return LessonResource::make($lesson)
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): LessonResource
    {
        $lesson->fill($request->validated());
        $lesson->saveInAvailableSlot();

        return LessonResource::make($lesson);
    }

    public function reschedule(RescheduleLessonRequest $request, Lesson $lesson): LessonResource
    {
        $startsAt = $request->date('starts_at');
        $duration = (int) abs($lesson->starts_at->diffInSeconds($lesson->ends_at));

        $lesson->fill([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addSeconds($duration),
        ]);
        $lesson->saveInAvailableSlot();

        return LessonResource::make($lesson);
    }

    public function renew(Lesson $lesson): JsonResponse
    {
        $next = new Lesson([
            'student_id' => $lesson->student_id,
            'starts_at' => $lesson->starts_at->copy()->addWeek(),
            'ends_at' => $lesson->ends_at->copy()->addWeek(),
        ]);
        $next->saveInAvailableSlot();

        return LessonResource::make($next)
            ->response()
            ->setStatusCode(201);
    }
}
