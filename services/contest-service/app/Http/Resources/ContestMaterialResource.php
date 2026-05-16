<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContestMaterialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contest_id' => $this->contest_id,
            'title' => $this->title,
            'original_filename' => $this->original_filename,
            'file_size' => $this->file_size,
            'order_index' => $this->order_index
        ];
    }
}
