<?php

namespace Kassakit\BillingPortal\Tests;

use Danestves\LaravelPolar\LaravelPolar;
use Danestves\LaravelPolar\LaravelPolarServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Kassakit\BillingPortal\Kassa;
use Kassakit\BillingPortal\KassaServiceProvider;
use Kassakit\BillingPortal\Tests\Fixtures\User;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $model) => 'Danestves\\LaravelPolar\\Database\\Factories\\'.class_basename($model).'Factory',
        );

        LaravelPolar::resetClient();
        Http::preventStrayRequests();
        Kassa::resolveBillableUsing(null);
    }

    protected function getPackageProviders($app): array
    {
        return [
            \Spatie\LaravelData\LaravelDataServiceProvider::class,
            LaravelPolarServiceProvider::class,
            \Spatie\WebhookClient\WebhookClientServiceProvider::class,
            KassaServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:EWcFBKBT8lGDNE8nQhTHY+wg19QlfmbhtO9Qnn3NfcA=');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('polar.access_token', 'polar_oat_test');
        $app['config']->set('polar.server', 'sandbox');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('kassa.plans', [
            ['key' => 'starter', 'name' => 'Starter', 'features' => ['1 project'],
                'monthly' => ['product_id' => 'prod_starter_m', 'price' => '$9'],
                'yearly' => ['product_id' => 'prod_starter_y', 'price' => '$90']],
            ['key' => 'pro', 'name' => 'Pro', 'highlight' => true,
                'monthly' => ['product_id' => 'prod_pro_m', 'price' => '$29']],
            ['key' => 'unset', 'name' => 'Not configured', 'monthly' => ['product_id' => null]],
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $dir = dirname((new \ReflectionClass(LaravelPolar::class))->getFileName(), 2).'/database/migrations/';

        foreach ([
            'create_polar_customers_table', 'create_polar_orders_table', 'create_polar_subscriptions_table',
            'make_polar_orders_product_id_nullable', 'update_polar_tables_with_lifecycle_columns',
            'store_external_id_on_polar_customers', 'unique_polar_orders_polar_id', 'create_webhook_calls_table',
        ] as $name) {
            if (is_file($dir.$name.'.php.stub')) {
                (require $dir.$name.'.php.stub')->up();
            }
        }
    }

    protected function user(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Ada', 'email' => uniqid().'@example.test', 'password' => 'x',
        ], $attributes));
    }

    /**
     * Synthetic checkout response. Keep this local: Composer's dist archive
     * for laravel-polar does not include its development fixtures.
     */
    protected function checkoutFixture(string $url): array
    {
        return [
            'id' => '00000000-0000-4000-8000-000000000001',
            'organization_id' => '00000000-0000-4000-8000-000000000002',
            'created_at' => '2026-01-01T00:00:00Z',
            'expires_at' => '2026-01-01T01:00:00Z',
            'status' => 'open',
            'payment_processor' => 'stripe',
            'client_secret' => 'fixture-only',
            'url' => $url,
            'success_url' => 'https://example.test/billing/success',
            'amount' => 900,
            'discount_amount' => 0,
            'net_amount' => 900,
            'total_amount' => 900,
            'currency' => 'usd',
            'allow_discount_codes' => false,
            'require_billing_address' => false,
            'is_discount_applicable' => false,
            'is_free_product_price' => false,
            'is_payment_required' => true,
            'is_payment_setup_required' => true,
            'is_payment_form_required' => true,
            'is_business_customer' => false,
            'payment_processor_metadata' => [],
            'billing_address_fields' => [
                'country' => 'required',
                'state' => 'optional',
                'city' => 'optional',
                'postal_code' => 'optional',
                'line1' => 'optional',
                'line2' => 'optional',
            ],
            'metadata' => [],
            'products' => [],
            'customer_metadata' => [],
        ];
    }

    protected function fakePolar(string $path, array $body = [], int $status = 200): void
    {
        Http::fake(['https://sandbox-api.polar.sh/'.ltrim($path, '/') => Http::response($body, $status)]);
    }
}
