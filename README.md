# Kassa Lite

Free plan picker and checkout for Laravel apps that sell subscriptions through [Polar](https://polar.sh).

Kassa Lite gives your customers a `/billing` page where they pick a plan (monthly or yearly) and pay with Polar's checkout. After payment they come straight back to your app with the subscription saved, and a middleware keeps paid routes for paying customers.

It is built on the free [danestves/laravel-polar](https://github.com/danestves/laravel-polar) package, which handles Polar's API and webhooks.

![Kassa Lite: pick a plan, pay on Polar's checkout, come back with an active subscription](https://raw.githubusercontent.com/MuhammadIbrahimli/kassa-lite/main/docs/img/demo.gif)

More screens (trial, past due, dark mode, phone) are on the [Kassa site](https://muhammadibrahimli.github.io/kassa-lite/#demo).

## Why use Kassa if Polar has a Customer Portal?

[Polar's Customer Portal](https://polar.sh/features/subscriptions#the-customer-portal) already handles plan changes, cancellations, payment methods and invoices. If linking to or embedding it fits your product, you don't need Kassa.

Use **Kassa Lite** when you want a native `/billing` page developed in Laravel: your customers see your branded, translatable plan picker and subscription status in your app, then pay through Polar. Lite also includes middleware to gate paid routes. The paid Kassa adds in-app plan changes, cancellations, resume and invoice history; card management still uses Polar. Kassa doesn't replace the payment provider.

## What's included

- Plan picker with a monthly/yearly switch and a "popular" badge
- Polar checkout and sync on return, so the subscription shows before the webhook arrives
- Current subscription status (active, trial, past due, ending)
- `kassa.subscribed` middleware to gate paid features, optionally per plan
- Bill a team instead of the user
- Translatable: publish the language files to add yours (English, Russian, Azerbaijani and Turkish included); light and dark mode
- Plain Blade and CSS, no front-end build step

## Requirements

- PHP 8.3+ (required by laravel-polar 3.5)
- Laravel 12 or 13 recommended; CI covers both. The dependency constraints still accept Laravel 11, but a clean install can be blocked by Composer's security checks.
- A Polar account (the sandbox works for testing)

## Install

```bash
composer require kassakit/billing-portal-lite -W
php artisan polar:install
php artisan vendor:publish --tag=kassa-config
```

`-W` lets Composer use Guzzle 7, which laravel-polar needs. A fresh Laravel 13 app starts with Guzzle 8, and without `-W` the install stops with a Guzzle conflict.

`polar:install` publishes laravel-polar's config and migrations and offers to run them.

Add your Polar keys to `.env`. Start with the sandbox:

```dotenv
POLAR_SERVER=sandbox
POLAR_ACCESS_TOKEN=...
POLAR_WEBHOOK_SECRET=...
```

In the Polar dashboard, add a webhook pointing at `https://your-app.test/polar/webhook`, and exclude `polar/*` from CSRF in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->validateCsrfTokens(except: ['polar/*']);
})
```

Enable at least these events: `subscription.created`, `subscription.updated`, `subscription.active`, `subscription.canceled`, `subscription.uncanceled`, `subscription.revoked`, `subscription.past_due`, `order.created`, `order.paid`, `order.updated`, `order.refunded`. The [laravel-polar README](https://github.com/danestves/laravel-polar#webhooks) lists every event it handles.

Polar's webhooks are processed on your queue, so keep a worker running (`php artisan queue:work`). For local testing you can set `QUEUE_CONNECTION=sync` instead.

Add the `Billable` trait to your `User` model:

```php
use Danestves\LaravelPolar\Billable;

class User extends Authenticatable
{
    use Billable;
}
```

## List your plans

Create one Polar product per plan and interval, then put their ids in `config/kassa.php`. `php artisan polar:products` lists the ids.

```php
'plans' => [
    [
        'key' => 'pro',
        'name' => 'Pro',
        'description' => 'For growing teams',
        'features' => ['Unlimited projects', 'Priority support'],
        'monthly' => ['product_id' => env('KASSA_PRO_MONTHLY'), 'price' => '$29'],
        'yearly' => ['product_id' => env('KASSA_PRO_YEARLY'), 'price' => '$290'],
        'highlight' => true,
    ],
],
```

Plans with no product id are hidden, so you can keep the config in git and set ids per environment. `price` is display text only; Polar always charges the price set on the product.

### Check the displayed prices before release

With `POLAR_SERVER=sandbox`, sandbox product IDs in your plan configuration, and a sandbox `POLAR_ACCESS_TOKEN` with `products:read` scope:

```bash
php artisan kassa:check-prices
```

Run this in your sandbox app or an opt-in pre-release job. It only reads Polar products; it never starts checkout or changes prices. A nonzero exit means at least one configured plan interval could not be verified or did not match. It checks the amount, currency and monthly/yearly interval. Use a plain USD or EUR label such as `$29` or `EUR 29.00`, and one active fixed price per product. The check does not guess at custom labels, multiple prices, taxes or discounts. It does not verify the production catalog.

Open `/billing` while signed in and you'll see your plans.

### Checkout language

Enable **Localized Checkout** in your Polar organization's **Settings → Preview Features**. Kassa passes supported non-English app locales to Polar. For English or an unsupported app locale, Kassa leaves Polar's language selection unchanged. To turn off the locale override, set `checkout_locale` to `false` in `config/kassa.php`. See [Polar's supported locales](https://polar.sh/docs/features/checkout/localization).

## Gate features

```php
Route::middleware(['auth', 'kassa.subscribed'])->group(...);
Route::middleware(['auth', 'kassa.subscribed:pro'])->group(...);
```

Browsers are sent to the billing page; JSON requests get HTTP 402.

## Bill a team

```php
use Kassakit\BillingPortal\Kassa;

Kassa::resolveBillableUsing(fn ($request) => $request->user()->currentTeam);
```

Put this in a service provider's `boot` method, and add `Billable` to the `Team` model.

## Customise

```bash
php artisan vendor:publish --tag=kassa-views
php artisan vendor:publish --tag=kassa-lang
```

Change the URL with `KASSA_PATH`, and the name, logo and accent colour under `brand` in `config/kassa.php`.

## Need more?

Kassa Lite covers signing up. The paid **[Kassa](https://muhammadibrahimli.github.io/kassa-lite/)** adds what customers need after that: plan changes with proration, cancel and resume, payment methods, and an invoice list with downloads. It uses the same config and views and replaces Lite with no code changes. One-time payment, from $49.

## Tests

```bash
composer test
```

All Polar calls are faked, so the tests run offline.

## Licence

MIT. Kassa Lite is independent and not affiliated with Polar or Laravel.
