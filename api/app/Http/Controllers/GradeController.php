<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\GradeResource;
use App\Models\Grade;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GradeController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return GradeResource::collection(Grade::query()->orderBy('order')->get());
    }
}
