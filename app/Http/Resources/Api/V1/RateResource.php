<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RateResource extends JsonResource
{
    /**
     * Transform rate DTO or array into standardized JSON.
     */
    public function toArray(Request $request): array
    {
        return [
            'courier' => $this->resource['courier'] ?? $this->courier,
            'courier_name' => $this->resource['courier_name'] ?? $this->courierName,
            'rate' => (float) ($this->resource['rate'] ?? $this->rate),
            'estimated_days' => (int) ($this->resource['estimated_days'] ?? $this->estimatedDays),
            'service_type' => (string) ($this->resource['service_type'] ?? $this->serviceType ?? 'Standard'),
        ];
    }
}
