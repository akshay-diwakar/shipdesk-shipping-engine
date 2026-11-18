<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ShipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Design decision: High-performance chunked bulk insert bypassing Eloquent hydration
     * with explicit sequential IDs to seed 500,000 shipments and ~1M history rows with full FK integrity.
     */
    public function run(): void
    {
        ini_set('memory_limit', '1024M');
        DB::disableQueryLog();

        $this->command?->info('Seeding admin user...');
        $admin = User::firstOrCreate(
            ['email' => 'admin@shipdesk.test'],
            [
                'name' => 'ShipDesk Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $this->command?->info('Ensuring 20 sellers exist...');
        $existingSellerCount = User::where('role', 'seller')->count();
        $sellersNeeded = max(0, 20 - $existingSellerCount);

        if ($sellersNeeded > 0) {
            User::factory()->count($sellersNeeded)->seller()->create();
        }

        $sellerIds = User::where('role', 'seller')->pluck('id')->all();

        $this->command?->info('Cleaning existing shipments for fresh 500,000 benchmark dataset...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('shipment_status_histories')->truncate();
        DB::table('shipments')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $totalShipments = (int) env('SEED_SHIPMENTS_COUNT', 500000);
        $chunkSize = 2500;
        $chunks = (int) ceil($totalShipments / $chunkSize);

        $couriers = ['courier-a', 'courier-b', 'courier-c'];
        $statuses = ['booked', 'in_transit', 'delivered', 'cancelled'];
        $paymentModes = ['prepaid', 'cod'];
        $pincodes = ['110001', '400001', '560001', '600001', '700001', '500001', '380001', '411001'];

        $this->command?->info("Seeding {$totalShipments} shipments in {$chunks} chunks of {$chunkSize}...");

        $now = Carbon::now();
        $currentId = 0;

        for ($c = 1; $c <= $chunks; $c++) {
            $shipmentRows = [];
            $historyRows = [];
            $itemsInThisChunk = min($chunkSize, $totalShipments - $currentId);

            for ($i = 0; $i < $itemsInThisChunk; $i++) {
                $currentId++;
                $sellerId = $sellerIds[array_rand($sellerIds)];
                $courier = $couriers[array_rand($couriers)];
                $status = $statuses[array_rand($statuses)];
                $paymentMode = $paymentModes[array_rand($paymentModes)];
                $pickup = $pincodes[array_rand($pincodes)];
                $delivery = $pincodes[array_rand($pincodes)];
                $weight = rand(200, 5000);
                $amount = round(rand(7000, 65000) / 100, 2);
                $daysAgo = rand(0, 30);
                $createdAt = $now->copy()->subDays($daysAgo)->subMinutes(rand(0, 1440))->toDateTimeString();

                $shipmentRows[] = [
                    'id' => $currentId,
                    'seller_id' => $sellerId,
                    'courier' => $courier,
                    'awb' => sprintf('AWB-%08d', $currentId),
                    'pickup_pincode' => $pickup,
                    'delivery_pincode' => $delivery,
                    'weight_grams' => $weight,
                    'payment_mode' => $paymentMode,
                    'amount' => $amount,
                    'status' => $status,
                    'created_at' => $createdAt,
                ];

                // 1-2 status history entries per shipment for fast insert
                $historyCount = rand(1, 2);
                $baseTime = Carbon::parse($createdAt);
                for ($h = 1; $h <= $historyCount; $h++) {
                    $hStatus = ($h === 1) ? 'booked' : $statuses[array_rand($statuses)];
                    $hTime = $baseTime->copy()->addHours($h * 2)->toDateTimeString();

                    $historyRows[] = [
                        'shipment_id' => $currentId,
                        'status' => $hStatus,
                        'note' => "Status transition to {$hStatus}",
                        'created_at' => $hTime,
                    ];
                }
            }

            // Insert chunk within a dedicated transaction for maximum disk I/O throughput
            DB::transaction(function () use ($shipmentRows, $historyRows) {
                DB::table('shipments')->insert($shipmentRows);

                foreach (array_chunk($historyRows, 1000) as $histChunk) {
                    DB::table('shipment_status_histories')->insert($histChunk);
                }
            });

            unset($shipmentRows, $historyRows);

            if ($c % 20 === 0 || $c === $chunks) {
                gc_collect_cycles();
                $this->command?->info("Inserted " . min($c * $chunkSize, $totalShipments) . " / {$totalShipments} shipments...");
            }
        }

        $this->command?->info('ShipmentSeeder completed successfully with 500,000 shipments!');
    }
}
