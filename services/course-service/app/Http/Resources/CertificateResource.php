<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CertificateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certificate_code' => $this->certificate_code,
            'issued_at' => $this->issued_at,
            'score' => $this->score,
            'first_name' => $this->first_name_snapshot,
            'last_name' => $this->last_name_snapshot,
            'course_title' => $this->course_title_snapshot,
        ];
    }
}
