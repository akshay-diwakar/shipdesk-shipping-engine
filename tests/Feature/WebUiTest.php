<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Services\Pincode\PincodeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_guest_can_view_login_and_register_pages(): void
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }

    public function test_seller_can_login_via_web_form(): void
    {
        $seller = User::factory()->seller()->create([
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $seller->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($seller);
    }

    public function test_authenticated_seller_can_access_dashboard_and_views(): void
    {
        $seller = User::factory()->seller()->create();
        $seller->wallet->update(['balance' => 1500.00]);

        $this->actingAs($seller)->get('/dashboard')->assertStatus(200);
        $this->actingAs($seller)->get('/rates')->assertStatus(200);
        $this->actingAs($seller)->get('/shipments')->assertStatus(200);
        $this->actingAs($seller)->get('/shipments/create')->assertStatus(200);
        $this->actingAs($seller)->get('/wallet')->assertStatus(200);
    }

    public function test_web_rate_calculator_returns_rates(): void
    {
        $seller = User::factory()->seller()->create();

        $this->mock(PincodeService::class, function ($mock) {
            $mock->shouldReceive('isValid')->andReturn(true);
        });

        Http::fake([
            '*/mock/delhivery/rates*' => Http::response(['base_cost' => 50, 'handling_fee' => 10, 'estimated_delivery_days' => 2], 200),
            '*/mock/bluedart/rates*' => Http::response(['total_price' => 70, 'transit_time_hours' => 48], 200),
            '*/mock/dtdc/rates*' => Http::response(['data' => ['rate' => 65, 'sla_days' => 3]], 200),
        ]);

        $response = $this->actingAs($seller)->postJson('/rates/calculate', [
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'weight_kg' => 0.5,
            'payment_mode' => 'prepaid',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'rates', 'warnings']);
    }

    public function test_seller_can_book_shipment_via_web_ui(): void
    {
        $seller = User::factory()->seller()->create();
        $seller->wallet->update(['balance' => 500.00]);

        $this->mock(PincodeService::class, function ($mock) {
            $mock->shouldReceive('isValid')->andReturn(true);
        });

        Http::fake([
            '*/mock/delhivery/bookings' => Http::response([
                'courier_code' => 'DELHIVERY',
                'tracking_number' => 'AWB-WEB-987654',
                'booking_status' => 'SUCCESS',
                'charge' => 65.00,
            ], 200),
        ]);

        $response = $this->actingAs($seller)->post('/shipments', [
            'courier' => 'delhivery',
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'weight_kg' => 0.5,
            'amount' => 65.00,
            'payment_mode' => 'prepaid',
            'sender_name' => 'Acme Sender',
            'sender_phone' => '+91 9876543210',
            'sender_address' => 'Okhla, New Delhi',
            'recipient_name' => 'Rahul Sharma',
            'recipient_phone' => '+91 9123456789',
            'recipient_address' => 'Bandra West, Mumbai',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('shipments', [
            'seller_id' => $seller->id,
            'courier' => 'delhivery',
            'pickup_pincode' => '110001',
            'delivery_pincode' => '400001',
            'awb' => 'AWB-WEB-987654',
        ]);

        // Wallet balance should be deducted from 500 to 435
        $this->assertEquals(435.00, $seller->fresh()->wallet->balance);
    }

    public function test_admin_can_access_sellers_list(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/sellers')->assertStatus(200);

        // Regular seller is forbidden
        $seller = User::factory()->seller()->create();
        $this->actingAs($seller)->get('/admin/sellers')->assertStatus(403);
    }

    public function test_authenticated_user_can_logout_via_web_ui(): void
    {
        $seller = User::factory()->seller()->create();

        $response = $this->actingAs($seller)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
