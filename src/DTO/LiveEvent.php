<?php declare(strict_types=1);

namespace KgBot\TikFinityWebhooks\DTO;

use KgBot\TikFinityWebhooks\Enums\LiveEventType;

/**
 * One TikTok LIVE event with typed values, ready to store or broadcast.
 *
 * It leaves out the webhook token. The user ID is a string because it is too large for a JavaScript number.
 */
final class LiveEvent
{
    public function __construct(
        public readonly LiveEventType $type,
        public readonly ?string $userId,
        public readonly ?string $username,
        public readonly ?string $nickname,
        public readonly ?string $avatarUrl,
        public readonly ?string $comment,
        public readonly ?int $giftId,
        public readonly ?string $giftName,
        /** As TikFinity reports it. Not confirmed whether this is per gift or for the whole combo. */
        public readonly ?int $coins,
        public readonly ?int $repeatCount,
        /** Not confirmed: no like webhook has been captured yet. */
        public readonly ?int $likeCount,
        /** Not confirmed: no like webhook has been captured yet. */
        public readonly ?int $totalLikeCount,
    ) {
    }

    public static function fromWebhook(LiveEventType $type, WebhookData $data): self
    {
        $request = $data->request();

        $string = static function (string $key) use ($request): ?string {
            $value = $request->input($key);

            return is_scalar($value) && $value !== '' ? (string) $value : null;
        };
        $int = static function (string $key) use ($string): ?int {
            $value = $string($key);

            return is_numeric($value) ? (int) $value : null;
        };

        return new self(
            type: $type,
            userId: $string('userId'),
            username: $string('username'),
            nickname: $string('nickname'),
            avatarUrl: $string('avatar_url') ?? $string('avatarUrl'),
            comment: $string('commandParams'),
            giftId: $int('giftId'),
            giftName: $string('giftName'),
            coins: $int('coins'),
            repeatCount: $int('repeatCount'),
            likeCount: $int('likeCount'),
            totalLikeCount: $int('totalLikeCount'),
        );
    }

    /** @return array<string, string|int|null> */
    public function toArray(): array
    {
        return ['type' => $this->type->value] + get_object_vars($this);
    }
}
