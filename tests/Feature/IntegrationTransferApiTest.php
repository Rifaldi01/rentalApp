<?php

namespace Tests\Feature;

use Tests\TestCase;

class IntegrationTransferApiTest extends TestCase
{
    public function test_integration_api_rejects_missing_or_invalid_shared_secret(): void
    {
        config(['services.stock_integration.shared_secret' => 'integration-test-secret']);

        $this->postJson('/api/integration/v1/transfers', [])->assertUnauthorized();

        $this->withHeader('X-Integration-Key', 'wrong-secret')
            ->postJson('/api/integration/v1/transfers', [])
            ->assertUnauthorized();
    }

    public function test_integration_api_validates_transfer_payload_after_authentication(): void
    {
        config(['services.stock_integration.shared_secret' => 'integration-test-secret']);

        $this->withHeader('X-Integration-Key', 'integration-test-secret')
            ->postJson('/api/integration/v1/transfers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'transfer_uuid',
                'requester_system',
                'provider_system',
                'lines',
            ]);
    }
}
