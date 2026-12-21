<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_success_json()
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'status' => 'ok',
                ],
            ]);
    }
}
