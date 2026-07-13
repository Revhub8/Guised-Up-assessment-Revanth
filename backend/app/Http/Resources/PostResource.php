<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'image_url' => $this->image_url,
            'authenticity_score' => $this->authenticity_score,
            'embedding_model' => $this->embedding_model,
            'created_at' => $this->created_at?->toIso8601String(),
            'author' => [
                'id' => $this->author->id,
                'name' => $this->author->name,
                'username' => $this->author->username,
            ],
        ];
    }
}
