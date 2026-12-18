<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_hindi' => $this->name_hindi,
            'code' => $this->code,
            'hsn_code' => $this->hsn_code,
            'gst_percent' => (float) $this->gst_percent,
            'taxability' => $this->taxability,
            'default_pack_kg' => (float) $this->default_pack_kg,
            'default_tare_kg' => (float) $this->default_tare_kg,
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
