<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\LessonResource;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $students = $request->user()->students()
            ->when(
                $request->filled('search'),
                fn (Builder $q): Builder => $q->whereAny(['first_name', 'last_name'], 'like', "%{$request->search}%")
            )
            ->with('grade:id,name')
            ->get();

        return StudentResource::collection($students)->response();
    }

    public function show(Student $student): JsonResponse
    {
        return StudentResource::make($student->load('grade:id,name'))->response();
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = $request->user()->students()->create($request->validated());

        return StudentResource::make($student->load('grade:id,name'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $student->update($request->validated());

        return StudentResource::make($student->load('grade:id,name'))->response();
    }

    public function destroy(Student $student): Response
    {
        DB::transaction(fn () => $student->delete());

        return response()->noContent();
    }

    public function lessons(Student $student): JsonResponse
    {
        $lessons = $student->lessons()->latest('starts_at')->get();

        return LessonResource::collection($lessons)->response();
    }
}
