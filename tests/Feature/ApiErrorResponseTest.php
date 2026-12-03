<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('api authentication failure returns consistent error shape with 401', function () {
    $response = $this->getJson('/api/v1/dashboard');

    $response->assertStatus(401)
        ->assertJsonStructure(['message', 'errors'])
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('api authorization failure returns consistent error shape with 403', function () {
    $seller = User::factory()->seller()->create();
    Sanctum::actingAs($seller);

    $response = $this->getJson('/api/v1/admin/sellers');

    $response->assertStatus(403)
        ->assertJsonStructure(['message', 'errors']);
});

test('api missing resource returns consistent error shape with 404', function () {
    $seller = User::factory()->seller()->create();
    Sanctum::actingAs($seller);

    $response = $this->getJson('/api/v1/shipments/99999999');

    $response->assertStatus(404)
        ->assertJsonStructure(['message', 'errors'])
        ->assertJsonPath('message', 'Resource not found.');
});

test('api validation failure returns consistent error shape with 422', function () {
    $seller = User::factory()->seller()->create();
    Sanctum::actingAs($seller);

    $response = $this->postJson('/api/v1/shipments', []);

    $response->assertStatus(422)
        ->assertJsonStructure(['message', 'errors']);
});
