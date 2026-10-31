<?php

namespace Tests\Feature;

use Tests\TestCase;

class MockCouriersTest extends TestCase
{
    public function test_courier_a_mock_rate_and_booking_shape(): void
    {
        $rateRes = $this->withHeaders(['X-Mock-Force-Success' => '1'])
            ->postJson('/mock/courier-a/rates', ['weight_grams' => 1000]);

        $rateRes->assertStatus(200)
            ->assertJsonStructure([
                'courier_code',
                'total_charge',
                'eta_days',
                'service_tier',
            ])
            ->assertJsonPath('courier_code', 'COURIER_A');

        $bookRes = $this->withHeaders(['X-Mock-Force-Success' => '1'])
            ->postJson('/mock/courier-a/bookings', ['weight_grams' => 1000]);

        $bookRes->assertStatus(200)
            ->assertJsonStructure([
                'courier_code',
                'tracking_number',
                'booking_status',
                'charge',
            ]);
    }

    public function test_courier_b_mock_rate_and_booking_shape(): void
    {
        $rateRes = $this->withHeaders(['X-Mock-Force-Success' => '1'])
            ->postJson('/mock/courier-b/rates', ['weight_grams' => 1000]);

        $rateRes->assertStatus(200)
            ->assertJsonStructure([
                'carrier',
                'pricing' => ['base_fare', 'fuel_surcharge', 'total_amount'],
                'transit_time_days',
            ])
            ->assertJsonPath('carrier', 'FastTrack-B');

        $bookRes = $this->withHeaders(['X-Mock-Force-Success' => '1'])
            ->postJson('/mock/courier-b/bookings', ['weight_grams' => 1000]);

        $bookRes->assertStatus(200)
            ->assertJsonStructure([
                'carrier',
                'consignment_id',
                'state',
                'total_billed',
            ]);
    }

    public function test_courier_c_mock_rate_and_booking_shape(): void
    {
        $rateRes = $this->withHeaders(['X-Mock-Force-Success' => '1'])
            ->postJson('/mock/courier-c/rates', ['weight_grams' => 1000]);

        $rateRes->assertStatus(200)
            ->assertJsonStructure([
                'provider',
                'quote' => ['cost', 'currency'],
                'expected_delivery_days',
                'guaranteed',
            ])
            ->assertJsonPath('provider', 'Courier-C-Prime');

        $bookRes = $this->withHeaders(['X-Mock-Force-Success' => '1'])
            ->postJson('/mock/courier-c/bookings', ['weight_grams' => 1000]);

        $bookRes->assertStatus(200)
            ->assertJsonStructure([
                'provider',
                'waybill',
                'order_status',
                'final_fee',
            ]);
    }

    public function test_mock_couriers_can_simulate_server_error(): void
    {
        $res = $this->withHeaders(['X-Mock-Force-Failure' => '1'])
            ->postJson('/mock/courier-a/rates', ['weight_grams' => 1000]);

        $res->assertStatus(500)
            ->assertJsonStructure(['error']);
    }
}
