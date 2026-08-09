<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Doctor */
class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'name' => $this->name,
            'specialty' => $this->specialty,
            'slot_minutes' => $this->slot_minutes,
            'works_from' => $this->works_from,
            'works_until' => $this->works_until,
        ];
    }
}
