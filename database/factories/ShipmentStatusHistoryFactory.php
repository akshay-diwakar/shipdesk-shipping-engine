<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentStatusHistory>
 */
class ShipmentStatusHistoryFactory extends Factory
{
    protected $model = ShipmentStatusHistory::class;

    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'status' => 'booked',
            'note' => 'Shipment initial booking',
            'created_at' => now(),
        ];
    }
}
