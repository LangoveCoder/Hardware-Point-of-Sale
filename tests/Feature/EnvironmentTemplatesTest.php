<?php

namespace Tests\Feature;

use Tests\TestCase;

class EnvironmentTemplatesTest extends TestCase
{
    public function test_environment_templates_exist_for_local_staging_and_production(): void
    {
        $this->assertFileExists(base_path('.env.example'));
        $this->assertFileExists(base_path('.env.staging.example'));
        $this->assertFileExists(base_path('.env.production.example'));
    }

    public function test_staging_and_production_templates_use_expected_runtime_defaults(): void
    {
        $stagingTemplate = file_get_contents(base_path('.env.staging.example'));
        $productionTemplate = file_get_contents(base_path('.env.production.example'));

        $this->assertIsString($stagingTemplate);
        $this->assertIsString($productionTemplate);

        $this->assertStringContainsString('APP_ENV=staging', $stagingTemplate);
        $this->assertStringContainsString('APP_DEBUG=false', $stagingTemplate);
        $this->assertStringContainsString('DB_CONNECTION=pgsql', $stagingTemplate);

        $this->assertStringContainsString('APP_ENV=production', $productionTemplate);
        $this->assertStringContainsString('APP_DEBUG=false', $productionTemplate);
        $this->assertStringContainsString('DB_CONNECTION=pgsql', $productionTemplate);
    }
}
