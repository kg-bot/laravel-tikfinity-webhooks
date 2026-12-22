<?php

namespace KgBot\TikFinityWebhooks\Tests;

use KgBot\TikFinityWebhooks\DTO\WebhookData;
use KgBot\TikFinityWebhooks\TikFinityWebhooksServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use ReflectionProperty;

abstract class TestCase extends Orchestra
{
    protected function tearDown(): void
    {
        (new ReflectionProperty(WebhookData::class, 'createTikTokProfileUsing'))->setValue(null, null);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [TikFinityWebhooksServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // The package does not merge its config, so this stands in for an app that published it.
        $app['config']->set('tikfinity-webhooks', require __DIR__ . '/../config/tikfinity-webhooks.php');
        $app['config']->set('tikfinity-webhooks.token', 'test-token');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    public static function giftPayload(array $overrides = []): array
    {
        return array_merge([
            'value1' => 'user123',
            'value2' => null,
            'value3' => '5655',
            'content' => 'TikTok Gift Webhook',
            'avatar_url' => 'https://example.test/avatar.webp',
            'userId' => '6915820862987355973',
            'username' => 'user123',
            'nickname' => 'User 123',
            'commandParams' => null,
            'giftId' => '5655',
            'giftName' => 'Rose',
            'coins' => '22',
            'repeatCount' => '22',
            'triggerTypeId' => '3',
            'tikfinityUserId' => '1229879',
            'tikfinityUsername' => 'streamer',
            'token' => 'test-token',
        ], $overrides);
    }

    public static function commentPayload(array $overrides = []): array
    {
        return array_merge(self::giftPayload(), [
            'value2' => 'Hello World',
            'value3' => null,
            'content' => 'Hello World',
            'commandParams' => 'Hello World',
            'giftId' => null,
            'giftName' => null,
            'coins' => null,
            'repeatCount' => null,
            'triggerTypeId' => '2',
        ], $overrides);
    }
}
