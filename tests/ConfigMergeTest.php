<?php

namespace MATests;

use Mostbyte\Auth\AuthServiceProvider;

/**
 * Сервис опубликовал config/mostbyte-auth.php до появления restricted_roles:
 * недостающие ключи подмешиваются из пакета, свои значения сервиса не меняются.
 */
class ConfigMergeTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('IDENTITY_RESTRICTED_ROLES');

        parent::tearDown();
    }

    private function registerWith(array $published): void
    {
        config(['mostbyte-auth' => $published]);

        (new AuthServiceProvider($this->app))->register();
    }

    private function published(): array
    {
        return [
            'identity' => [
                'base_url' => 'https://identity.example',
                'version' => 'v1',
                'headers' => ['Accept' => 'application/json'],
            ],
            'ttl' => 60,
            'local_development' => true,
        ];
    }

    public function test_missing_keys_are_merged_and_service_values_kept(): void
    {
        $this->registerWith($this->published());

        $this->assertSame('https://identity.example', config('mostbyte-auth.identity.base_url'));
        $this->assertSame(60, config('mostbyte-auth.ttl'));
        $this->assertTrue(config('mostbyte-auth.local_development'));
        $this->assertSame(['courier'], config('mostbyte-auth.restricted_roles'));
        $this->assertSame(['identity'], config('mostbyte-auth.guard'));
    }

    public function test_env_overrides_restricted_roles(): void
    {
        putenv('IDENTITY_RESTRICTED_ROLES=courier, waiter');

        $this->registerWith($this->published());

        $this->assertSame(['courier', 'waiter'], config('mostbyte-auth.restricted_roles'));
    }
}
