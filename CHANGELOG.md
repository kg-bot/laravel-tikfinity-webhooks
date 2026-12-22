# Changelog

## 1.1.0

Existing class names, method signatures, config keys, routes and responses are unchanged.

### Added
- Laravel 13 support.
- Routes for likes, follows and shares: `/like`, `/follow` and `/share`, each with its own `pipes` entry. They do nothing until you add pipes.
- `LiveEvent`, a typed copy of the event that is safe to store or broadcast: it leaves out the webhook token.

### Fixed
- `WebhookData::giftId()` and `repeatCount()` no longer throw a `TypeError` on the string values TikFinity sends.
- `WebhookData::avatarUrl()` returns the avatar. It looked for `avatarUrl`, but TikFinity sends `avatar_url`.

### Security
- The config file no longer contains a default webhook token. **If you relied on it, treat it as leaked:** generate a new one, set it as `TIKTOK_WEBHOOK_TOKEN`, and update the `token` in your webhook URLs in TikFinity. If you already published the config file, also remove the default from your copy.
- The token check refuses every request when no token is configured. Before, a request without a token passed. As before, the check is skipped in the `local` environment, so never run a public site with `APP_ENV=local`.
- A newly published config no longer uses the `web` middleware, whose CSRF check refuses webhooks sent by POST. A config you already published is not affected.
