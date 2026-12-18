<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type?->value ?? $this->type,
            'code' => $this->code,
            'name' => $this->name,
            'name_hindi' => $this->name_hindi,
            'mobile' => $this->mobile,
            'area_id' => $this->area_id,
            'credit_limit' => (float) $this->credit_limit,
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
