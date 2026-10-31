<?php

namespace Database\Factories;

use App\Models\CourierApiLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CourierApiLog>
 */
class CourierApiLogFactory extends Factory
{
    protected $model = CourierApiLog::class;

    public function definition(): array
    {
        return [
            'courier' => fake()->randomElement(['courier-a', 'courier-b', 'courier-c']),
            'endpoint' => '/mock/courier/rates',
            'request' => ['weight' => 500, 'pickup_pincode' => '110001', 'delivery_pincode' => '400001'],
            'response' => ['status' => 'OK', 'rate' => 120.00],
            'status_code' => 200,
            'duration_ms' => fake()->numberBetween(100, 3000),
            'success' => true,
            'created_at' => now(),
        ];
    }
}
