<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

class DashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'lessons' => LessonResource::collection($this->resource['lessons']),
            'recent_reports' => LessonResource::collection($this->resource['recent_reports']),
            'week_count' => $this->resource['week_count'],
            'active_students' => $this->resource['active_students'],
        ];
    }
}
