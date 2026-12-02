<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,

            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),

            'created_by' => $this->created_by,

            'creator' => new UserResource(
                $this->whenLoaded('creator')
            ),

            'developers' => UserResource::collection(
                $this->whenLoaded('developers')
            ),

            'tasks_count' => $this->whenCounted('tasks'),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
