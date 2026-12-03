<?php

namespace Tests\Feature;

use App\Models\CourierApiLog;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Pincode\PincodeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentBookingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_can_book_shipment_via_chosen_courier(): void
    {
        $seller = User::factory()->seller()->create();
        $seller->wallet->update(['balance' => 500.00]);
        Sanctum::actingAs($seller);

        $this->mock(PincodeService::class, function ($mock) {
            $mock->shouldReceive('isValid')->andReturn(true);
        });

        Http::fake([
            '*/mock/delhivery/bookings' => Http::response([
                'courier_code' => 'DELHIVERY',
                'tracking_number' => 'AWB-DEL-123456',
                'booking_status' => 'SUCCESS',
                'charge' => 120.00,
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/shipments', [
            'courier' => 'delhivery',
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'weight_grams' => 500,
            'payment_mode' => 'prepaid',
            'amount' => 120.00,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.seller_id', $seller->id)
            ->assertJsonPath('data.courier', 'delhivery')
            ->assertJsonPath('data.awb', 'AWB-DEL-123456')
            ->assertJsonPath('data.status', 'booked')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'seller_id',
                    'courier',
                    'awb',
                    'pickup_pincode',
                    'delivery_pincode',
                    'weight_grams',
                    'payment_mode',
                    'amount',
                    'status',
                    'created_at',
                    'status_histories' => [
                        '*' => ['id', 'status', 'note', 'created_at'],
                    ],
                ],
            ]);

        $this->assertEquals(120.00, $response->json('data.amount'));

        // Verify database records
        $this->assertDatabaseHas('shipments', [
            'seller_id' => $seller->id,
            'courier' => 'delhivery',
            'awb' => 'AWB-DEL-123456',
            'status' => 'booked',
        ]);

        $this->assertDatabaseHas('shipment_status_histories', [
            'status' => 'booked',
        ]);

        // Verify wallet was debited
        $this->assertDatabaseHas('wallets', [
            'id' => $seller->wallet->id,
            'balance' => 380.00,
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $seller->wallet->id,
            'type' => 'debit',
            'amount' => 120.00,
            'reference' => 'AWB-DEL-123456',
            'balance_after' => 380.00,
        ]);

        // Verify courier API log was recorded
        $this->assertDatabaseHas('courier_api_logs', [
            'courier' => 'delhivery',
            'status_code' => 200,
            'success' => true,
        ]);
    }

    public function test_booking_rejected_with_402_if_insufficient_wallet_balance(): void
    {
        $seller = User::factory()->seller()->create();
        $seller->wallet->update(['balance' => 50.00]);
        Sanctum::actingAs($seller);

        $response = $this->postJson('/api/v1/shipments', [
            'courier' => 'delhivery',
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'weight_grams' => 500,
            'payment_mode' => 'prepaid',
            'amount' => 120.00,
        ]);

        $response->assertStatus(402)
            ->assertJsonStructure(['message']);

        // Assert no shipment was created
        $this->assertDatabaseMissing('shipments', [
            'seller_id' => $seller->id,
        ]);
    }

    public function test_booking_fails_validation_for_invalid_courier(): void
    {
        $seller = User::factory()->seller()->create();
        $seller->wallet->update(['balance' => 500.00]);
        Sanctum::actingAs($seller);

        $response = $this->postJson('/api/v1/shipments', [
            'courier' => 'unsupported-courier',
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'weight_grams' => 500,
            'payment_mode' => 'prepaid',
            'amount' => 120.00,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['courier']);
    }
}
