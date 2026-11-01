<?php

namespace Database\Factories;

use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WebhookEvent>
 */
class WebhookEventFactory extends Factory
{
    protected $model = WebhookEvent::class;

    public function definition(): array
    {
        return [
            'event_id' => 'evt_' . fake()->unique()->lexify('????????????'),
            'payload' => [
                'event' => 'payment.captured',
                'payment' => [
                    'id' => 'pay_' . fake()->lexify('????????????'),
                    'amount' => 50000,
                    'status' => 'captured',
                ],
            ],
            'processed_at' => now(),
            'created_at' => now(),
        ];
    }
}
