# Changelog

## Unreleased
- Polar's checkout opens in the app's language when Polar offers it (Spanish, German, French, Portuguese, Turkish and more). Turn off with `kassa.checkout_locale`. Enable Localized Checkout in Polar to use it.

- Portal subtitle now says what Lite does (pick a plan, see your subscription). It used to mention payment methods and invoices, which are in the paid Kassa.

## v0.1.0 (2026-12-14)

- Plan picker, Polar checkout and sync on return
- Subscription status, `kassa.subscribed` middleware, custom billable (teams)
- en, ru, az, tr translations
- README: install with `-W` on Laravel 13 (Guzzle 7 for laravel-polar), list the webhook events, run a queue worker
