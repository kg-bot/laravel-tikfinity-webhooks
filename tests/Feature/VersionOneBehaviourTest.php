<?php

use Illuminate\Http\Request;
use Illuminate\Validation\UnauthorizedException;
use KgBot\TikFinityWebhooks\Contracts\TikTokProfileContract;
use KgBot\TikFinityWebhooks\DTO\WebhookData;
use KgBot\TikFinityWebhooks\Exceptions\EventNotAllowed;
use KgBot\TikFinityWebhooks\Exceptions\ProfileBanned;
use KgBot\TikFinityWebhooks\Models\TiktokProfile;
use KgBot\TikFinityWebhooks\Tests\TestCase;

/*
 * What apps built on v1.0 / dev-main already rely on. These passed before v1.1 was written;
 * a change that breaks one of them breaks an existing app.
 */

it('accepts gifts and comments by GET and POST with an empty 200', function (string $method, string $event) {
    $payload = $event === 'gift' ? TestCase::giftPayload() : TestCase::commentPayload();

    $response = $this->call($method, "/tikfinity-webhooks/$event", $payload);

    $response->assertOk();
    expect($response->getContent())->toBe('');
    expect(TiktokProfile::query()->sole()->username)->toBe('user123');
})->with(['GET', 'POST'])->with(['gift', 'comment']);

it('names its routes', function () {
    expect(route('tikfinity-webhooks.gift', absolute: false))->toBe('/tikfinity-webhooks/gift')
        ->and(route('tikfinity-webhooks.comment', absolute: false))->toBe('/tikfinity-webhooks/comment');
});

it('refuses a wrong or missing token', function (?string $token) {
    $this->withoutExceptionHandling()
        ->get('/tikfinity-webhooks/gift?' . http_build_query(TestCase::giftPayload(['token' => $token])));
})->with(['wrong', null])->throws(UnauthorizedException::class);

it('lets pipe exceptions reach the app', function () {
    $this->withoutExceptionHandling()
        ->get('/tikfinity-webhooks/gift?' . http_build_query(TestCase::commentPayload()));
})->throws(EventNotAllowed::class);

it('stops banned profiles', function () {
    TiktokProfile::query()->create([
        'user_id' => 6915820862987355973, 'username' => 'user123', 'nickname' => 'User 123', 'is_banned' => true,
    ]);

    $this->withoutExceptionHandling()
        ->get('/tikfinity-webhooks/gift?' . http_build_query(TestCase::giftPayload()));
})->throws(ProfileBanned::class);

it('uses the profile closure an app registers', function () {
    $profile = new class implements TikTokProfileContract {
        public function isBanned(): bool
        {
            return false;
        }
    };
    WebhookData::createProfileUsing(fn (Request $request) => $profile);

    expect((new WebhookData(new Request(TestCase::giftPayload())))->user())->toBe($profile);
});

it('reads the payload', function () {
    $data = new WebhookData(new Request(TestCase::giftPayload()));

    expect($data->username())->toBe('user123')
        ->and($data->nickname())->toBe('User 123')
        ->and($data->userId())->toBe(6915820862987355973)
        ->and($data->event())->toBe('TikTok Gift Webhook')
        ->and($data->isGiftEvent())->toBeTrue()
        ->and($data->giftName())->toBe('Rose')
        ->and($data->coins())->toBe(22)
        ->and($data->comment())->toBeNull()
        ->and($data->coins)->toBe(22)
        ->and($data->triggerTypeId)->toBe('3')
        ->and($data->avatar_url)->toBe('https://example.test/avatar.webp');
});

it('reads a comment, which has no gift', function () {
    $data = new WebhookData(new Request(TestCase::commentPayload()));

    expect($data->isGiftEvent())->toBeFalse()
        ->and($data->giftId())->toBeNull()
        ->and($data->repeatCount())->toBeNull()
        ->and($data->coins())->toBe(0)
        ->and($data->comment())->toBe('Hello World');
});
