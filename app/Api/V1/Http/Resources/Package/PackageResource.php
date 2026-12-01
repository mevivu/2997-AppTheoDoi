<?php

namespace App\Api\V1\Http\Resources\Package;

use Exception;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonSerializable;

class PackageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     * @throws Exception
     */
    public function toArray($request): array|JsonSerializable|Arrayable
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => (float) $this->price,
            'days' => $this->days !== null ? (int) $this->days : null,
            'description' => json_decode($this->description),
            'value_message' => $this->value_message !== null && trim((string) $this->value_message) !== ''
                ? trim((string) $this->value_message)
                : null,
            'type' => $this->type,
            'code' => $this->code,
            'discount_type' => $this->discount_type?->value ?? 'none',
            'discount_value' => (float) ($this->discount_value ?? 0),
            'discount_amount' => (float) ($this->discount_amount ?? 0),
            'discount_code' => $this->discount_code,
            'max_devices' => (int) ($this->max_devices ?? 1),
            'is_auto_renew' => (bool) ($this->is_auto_renew ?? false),
            'is_sale' => (bool) ($this->is_sale ?? false),
            'sale_title' => $this->sale_title,
            'sale_start_at' => $this->sale_start_at?->format('Y-m-d H:i:s'),
            'sale_end_at' => $this->sale_end_at?->format('Y-m-d H:i:s'),
            'is_sale_active' => (bool) $this->is_sale_active,
            'sale_start_time' => $this->sale_start_time,
            'ad_duration_hours' => $this->ad_duration_hours,
            'final_price' => (float) $this->final_price,
            'has_discount' => (bool) $this->has_discount,
        ];
    }
}
