<?php

use Illuminate\Http\Request;
use Illuminate\Validation\UnauthorizedException;
use KgBot\TikFinityWebhooks\Contracts\PipeContract;
use KgBot\TikFinityWebhooks\DTO\LiveEvent;
use KgBot\TikFinityWebhooks\DTO\WebhookData;
use KgBot\TikFinityWebhooks\Enums\LiveEventType;
use KgBot\TikFinityWebhooks\Http\Middleware\VerifyTikTokWebhookMiddleware;
use KgBot\TikFinityWebhooks\Tests\TestCase;

it('reads gift numbers and the avatar from a real payload', function () {
    $data = new WebhookData(new Request(TestCase::giftPayload()));

    expect($data->giftId())->toBe(5655)
        ->and($data->repeatCount())->toBe(22)
        ->and($data->giftId)->toBe(5655)
        ->and($data->avatarUrl())->toBe('https://example.test/avatar.webp');
});

it('still reads the avatarUrl key', function () {
    $data = new WebhookData(new Request(['avatarUrl' => 'https://example.test/old.webp']));

    expect($data->avatarUrl())->toBe('https://example.test/old.webp');
});

it('sends likes, follows and shares through their own pipes', function (string $event) {
    $pipe = new class implements PipeContract {
        public array $seen = [];

        public function handle(WebhookData $webhookData, Closure $next): mixed
        {
            $this->seen[] = $webhookData->username();

            return $next($webhookData);
        }
    };
    config(["tikfinity-webhooks.pipes.$event" => [$pipe]]);

    $response = $this->get("/tikfinity-webhooks/$event?token=test-token&username=user123&event=other");

    $response->assertOk();
    expect($response->getContent())->toBe('')->and($pipe->seen)->toBe(['user123']);
})->with(['like', 'follow', 'share']);

it('checks the token on the new routes and ignores them when an older config has no pipes', function () {
    config(['tikfinity-webhooks.pipes' => ['gift' => [], 'comment' => []]]);

    $this->get('/tikfinity-webhooks/like?token=test-token')->assertOk();
    $this->withoutExceptionHandling()->get('/tikfinity-webhooks/like?token=wrong');
})->throws(UnauthorizedException::class);

it('refuses every request when no token is configured', function (?string $configured, string $query) {
    config(['tikfinity-webhooks.token' => $configured]);

    $this->withoutExceptionHandling()->get("/tikfinity-webhooks/like$query");
})->with([[null, ''], ['', '?token=']])->throws(UnauthorizedException::class);

it('ships without a default token or the web middleware', function () {
    $config = require __DIR__ . '/../../config/tikfinity-webhooks.php';

    expect($config['token'])->toBeNull()
        ->and($config['routes']['middlewares'])->toBe([VerifyTikTokWebhookMiddleware::class]);
});

it('turns a gift into a typed event without the token', function () {
    $event = LiveEvent::fromWebhook(LiveEventType::Gift, new WebhookData(new Request(TestCase::giftPayload())));

    expect($event->toArray())->toBe([
        'type' => 'gift',
        'userId' => '6915820862987355973',
        'username' => 'user123',
        'nickname' => 'User 123',
        'avatarUrl' => 'https://example.test/avatar.webp',
        'comment' => null,
        'giftId' => 5655,
        'giftName' => 'Rose',
        'coins' => 22,
        'repeatCount' => 22,
        'likeCount' => null,
        'totalLikeCount' => null,
    ]);
});
