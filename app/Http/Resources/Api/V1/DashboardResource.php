<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * Transform dashboard metrics into standardized JSON response.
     */
    public function toArray(Request $request): array
    {
        return [
            'scope' => $this->resource['scope'],
            'cached_at' => $this->resource['cached_at'],
            'status_counts' => $this->resource['status_counts'],
            'revenue_per_day' => $this->resource['revenue_per_day'],
        ];
    }
}
