<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

test('health endpoint returns 200 when database and redis are healthy', function () {
    $response = $this->getJson('/api/health');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'ok',
            'services' => [
                'database' => 'ok',
                'redis' => 'ok',
            ],
        ])
        ->assertJsonStructure([
            'status',
            'services' => ['database', 'redis'],
            'message',
            'errors',
        ]);
});

test('health endpoint returns 503 when a service is unavailable', function () {
    Redis::shouldReceive('connection->ping')
        ->andThrow(new RuntimeException('Redis connection refused'));

    $response = $this->getJson('/api/health');

    $response->assertStatus(503)
        ->assertJson([
            'status' => 'error',
            'services' => [
                'redis' => 'error',
            ],
        ]);
});
