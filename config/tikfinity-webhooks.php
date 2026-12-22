<?php

return [
    'model' => KgBot\TikFinityWebhooks\Models\TiktokProfile::class,

    'migrations' => [
        'execute' => true,
    ],

    'routes' => [
        'prefix' => 'tikfinity-webhooks',
        'name' => 'tikfinity-webhooks.',
        'middlewares' => [
            \KgBot\TikFinityWebhooks\Http\Middleware\VerifyTikTokWebhookMiddleware::class
        ],
    ],

    'pipes' => [
        'comment' => [
            \KgBot\TikFinityWebhooks\Pipes\SkipIfProfileIsBanned::class,
        ],
        'gift' => [
            \KgBot\TikFinityWebhooks\Pipes\VerifyGiftWebhook::class,
            \KgBot\TikFinityWebhooks\Pipes\SkipIfProfileIsBanned::class,
        ],
        'like' => [],
        'follow' => [],
        'share' => [],
    ],

    /**
     * Token to verify that the request is coming from Authorized TikFinity webhook.
     * Without one, every request is refused outside the local environment.
     */
    'token' => env('TIKTOK_WEBHOOK_TOKEN'),
];