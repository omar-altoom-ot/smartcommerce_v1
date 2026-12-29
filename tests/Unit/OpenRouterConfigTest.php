<?php

namespace Tests\Unit;

use App\Services\OpenRouterService;
use Tests\TestCase;

class OpenRouterConfigTest extends TestCase
{
    public function test_openrouter_config_has_a_default_model_and_usable_key(): void
    {
        config(['services.openrouter.key' => '', 'services.openrouter.model' => 'openrouter/free']);
        $service = app(OpenRouterService::class);

        $this->assertSame('', $service->apiKey());
        $this->assertFalse($service->isConfigured());
        $this->assertSame('openrouter/free', $service->model());

        config(['services.openrouter.key' => 'test-key']);
        $this->assertSame('test-key', $service->apiKey());
        $this->assertTrue($service->isConfigured());
    }
}
