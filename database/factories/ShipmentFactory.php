<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'seller_id' => User::factory()->seller(),
            'courier' => fake()->randomElement(['courier-a', 'courier-b', 'courier-c']),
            'awb' => strtoupper(fake()->unique()->bothify('AWB-????-########')),
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'weight_grams' => fake()->numberBetween(200, 5000),
            'payment_mode' => fake()->randomElement(['prepaid', 'cod']),
            'amount' => fake()->randomFloat(2, 50, 800),
            'status' => 'booked',
            'created_at' => now(),
        ];
    }
}
