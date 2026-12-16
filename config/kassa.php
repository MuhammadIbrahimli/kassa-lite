<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portal URL and middleware
    |--------------------------------------------------------------------------
    |
    | The billing portal is served at /{path}. It runs behind the middleware
    | listed here, so only signed-in users can reach it.
    |
    */

    'path' => env('KASSA_PATH', 'billing'),

    'middleware' => ['web', 'auth'],

    /*
    |--------------------------------------------------------------------------
    | Subscription type
    |--------------------------------------------------------------------------
    |
    | The laravel-polar subscription "type" this portal manages. Leave it as
    | "default" unless you run several subscriptions per customer.
    |
    */

    'subscription_type' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Checkout language
    |--------------------------------------------------------------------------
    |
    | When true, Polar's checkout opens in your app's current locale if Polar
    | offers that language (Spanish, German, French, Portuguese, Turkish and
    | more). Enable Localized Checkout in your Polar organization first. When
    | Kassa does not supply a locale, Polar uses its usual language selection.
    |
    */

    'checkout_locale' => true,

    /*
    |--------------------------------------------------------------------------
    | Branding
    |--------------------------------------------------------------------------
    */

    'brand' => [
        'name' => env('APP_NAME', 'Laravel'),
        'logo_url' => null,
        'accent' => '#4f46e5',
        'back_url' => '/dashboard',
        'terms_url' => null,
        'support_email' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plans
    |--------------------------------------------------------------------------
    |
    | One entry per plan. Each interval points at a Polar product id
    | (php artisan polar:products lists them). "price" is display text only:
    | Polar always charges the price set on the product.
    |
    | Leave an interval out if the plan is not sold that way.
    |
    */

    'plans' => [
        [
            'key' => 'starter',
            'name' => 'Starter',
            'description' => 'For individuals getting started.',
            'features' => ['1 project', 'Email support'],
            'monthly' => ['product_id' => env('KASSA_STARTER_MONTHLY'), 'price' => '$9'],
            'yearly' => ['product_id' => env('KASSA_STARTER_YEARLY'), 'price' => '$90'],
        ],
        [
            'key' => 'pro',
            'name' => 'Pro',
            'description' => 'For growing teams.',
            'features' => ['Unlimited projects', 'Priority support', 'Team members'],
            'monthly' => ['product_id' => env('KASSA_PRO_MONTHLY'), 'price' => '$29'],
            'yearly' => ['product_id' => env('KASSA_PRO_YEARLY'), 'price' => '$290'],
            'highlight' => true,
        ],
    ],

];
