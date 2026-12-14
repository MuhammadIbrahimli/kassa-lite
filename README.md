# Kassa Lite

Free plan picker and checkout for Laravel apps that sell subscriptions through [Polar](https://polar.sh).

Kassa Lite gives your customers a `/billing` page where they pick a plan (monthly or yearly) and pay with Polar's checkout. After payment they come straight back to your app with the subscription saved.

It is built on the free [danestves/laravel-polar](https://github.com/danestves/laravel-polar) package.

## What's included

- Plan picker with a monthly/yearly switch and a "popular" badge
- Polar checkout and sync on return
- Current subscription status (active, trial, past due, ending)
- `kassa.subscribed` middleware to gate paid features, optionally per plan
- Bill a team instead of the user
- English, Russian, Azerbaijani and Turkish; light and dark mode

## Need more?

The full **[Kassa](https://muhammadibrahimli.github.io/kassa-lite/)** adds plan changes with proration, cancel and resume, payment methods, and an invoice list with downloads. It installs over Lite with no code changes.

## Install

```bash
composer require kassakit/billing-portal-lite
php artisan polar:install
php artisan vendor:publish --tag=kassa-config
```

Add the `Billable` trait from laravel-polar to your `User` model, then list your plans in `config/kassa.php`:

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

Plans with no product id are hidden, so you can keep the config in git and set ids per environment.

## Gate features

```php
Route::middleware(['auth', 'kassa.subscribed'])->group(...);
Route::middleware(['auth', 'kassa.subscribed:pro'])->group(...);
```

Browsers are sent to the billing page; JSON requests get HTTP 402.

## Customise

```bash
php artisan vendor:publish --tag=kassa-views
php artisan vendor:publish --tag=kassa-lang
```

## Tests

```bash
composer test
```

All Polar calls are faked, so the tests run offline.

## Licence

MIT. Kassa Lite is independent and not affiliated with Polar or Laravel.
