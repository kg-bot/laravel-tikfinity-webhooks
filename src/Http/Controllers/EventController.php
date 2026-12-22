<?php declare(strict_types=1);

namespace KgBot\TikFinityWebhooks\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Pipeline;
use KgBot\TikFinityWebhooks\DTO\WebhookData;

/** Runs the pipes configured for the event named in the route (like, follow or share). */
class EventController extends Controller
{
    public function __invoke(WebhookData $webhookData, string $event)
    {
        Pipeline::send($webhookData)
            ->through(config("tikfinity-webhooks.pipes.$event", []))
            ->thenReturn();
    }
}
