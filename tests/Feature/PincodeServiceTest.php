<?php

namespace Tests\Feature;

use App\Services\Pincode\PincodeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PincodeServiceTest extends TestCase
{
    protected PincodeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PincodeService::class);
        Cache::flush();
    }

    public function test_successful_pincode_lookup_and_caching(): void
    {
        Http::fake([
            'https://api.postalpincode.in/pincode/110001' => Http::response([
                [
                    'Status' => 'Success',
                    'PostOffice' => [
                        [
                            'District' => 'Central Delhi',
                            'State' => 'Delhi',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = $this->service->lookup('110001');

        $this->assertTrue($result['valid']);
        $this->assertEquals('Central Delhi', $result['district']);
        $this->assertEquals('Delhi', $result['state']);
        $this->assertFalse($result['is_fallback']);

        // Verify it was cached in cache store
        Http::fake([
            'https://api.postalpincode.in/pincode/110001' => Http::response([], 500),
        ]);

        $cachedResult = $this->service->lookup('110001');
        $this->assertTrue($cachedResult['valid']);
        $this->assertEquals('Central Delhi', $cachedResult['district']);
    }

    public function test_invalid_pincode_format_fails_immediately(): void
    {
        Http::fake();

        $result = $this->service->lookup('012345'); // Starts with 0
        $this->assertFalse($result['valid']);

        $result2 = $this->service->lookup('ABC123'); // Non-numeric
        $this->assertFalse($result2['valid']);

        Http::assertNothingSent();
    }

    public function test_upstream_not_found_returns_invalid(): void
    {
        Http::fake([
            'https://api.postalpincode.in/pincode/999999' => Http::response([
                [
                    'Status' => 'Error',
                    'Message' => 'No records found',
                    'PostOffice' => null,
                ],
            ], 200),
        ]);

        $result = $this->service->lookup('999999');

        $this->assertFalse($result['valid']);
        $this->assertFalse($result['is_fallback']);
    }

    public function test_graceful_fallback_when_api_times_out(): void
    {
        Http::fake([
            'https://api.postalpincode.in/pincode/560001' => Http::response('Server timeout', 504),
        ]);

        $result = $this->service->lookup('560001');

        $this->assertTrue($result['valid']);
        $this->assertTrue($result['is_fallback']);
        $this->assertEquals('Unknown', $result['district']);
    }
}
