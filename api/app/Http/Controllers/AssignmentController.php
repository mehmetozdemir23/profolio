<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;

class AssignmentController extends Controller
{
    public function store(StoreAssignmentRequest $request, Lesson $lesson): JsonResponse
    {
        $assignment = $lesson->assignments()->create($request->validated());

        return AssignmentResource::make($assignment)
            ->response()
            ->setStatusCode(201);
    }
}
