<?php declare(strict_types=1);

namespace KgBot\TikFinityWebhooks\Enums;

enum LiveEventType: string
{
    case Gift = 'gift';
    case Comment = 'comment';
    case Like = 'like';
    case Follow = 'follow';
    case Share = 'share';
}
