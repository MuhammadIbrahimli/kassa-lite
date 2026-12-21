<?php

namespace Kassakit\BillingPortal\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Kassakit\BillingPortal\Tests\TestCase;

final class CheckPricesTest extends TestCase
{
    private const MONTH = '00000000-0000-4000-8000-000000000001';
    private const YEAR = '00000000-0000-4000-8000-000000000002';

    public function test_it_checks_each_configured_interval_and_ignores_archived_prices(): void
    {
        $this->setPlans(withYear: true);
        $month = $this->product(self::MONTH, 2900);
        $month['prices'][] = array_replace($month['prices'][0], ['is_archived' => true, 'price_amount' => 3900]);
        $this->fakeProducts($month, $this->product(self::YEAR, 29000, 'year', 'eur'));

        $this->artisan('kassa:check-prices')->expectsOutput('Verified 2 Kassa price(s) against Polar Sandbox.')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && $r->url() === 'https://sandbox-api.polar.sh/v1/products/'.self::MONTH
            && $r->hasHeader('Authorization', 'Bearer polar_oat_test')
            && $r->hasHeader('Polar-Version', '2026-10'));
    }

    public function test_it_reports_stale_display_price_and_fails(): void
    {
        $this->setPlans();
        $this->fakeProducts($this->product(self::MONTH, 3900));

        $this->artisan('kassa:check-prices')
            ->expectsOutput('pro / monthly: Label USD 29.00 differs from Polar USD 39.00.')
            ->assertFailed();
    }

    public function test_it_reports_wrong_currency_even_when_the_number_matches(): void
    {
        $this->setPlans();
        $this->fakeProducts($this->product(self::MONTH, 2900, currency: 'eur'));

        $this->artisan('kassa:check-prices')
            ->expectsOutput('pro / monthly: Label USD 29.00 differs from Polar EUR 29.00.')
            ->assertFailed();
    }

    public function test_it_fails_if_billing_cadence_does_not_match(): void
    {
        $this->setPlans();
        $this->fakeProducts($this->product(self::MONTH, 2900, 'year'));

        $this->artisan('kassa:check-prices')->expectsOutput('pro / monthly: Polar billing interval does not match this plan.')->assertFailed();
    }

    public function test_it_does_not_guess_which_available_price_applies(): void
    {
        $this->setPlans();
        $product = $this->product(self::MONTH, 2900);
        $product['prices'][] = array_replace($product['prices'][0], ['price_currency' => 'eur']);
        $this->fakeProducts($product);

        $this->artisan('kassa:check-prices')->expectsOutput('pro / monthly: Cannot verify pricing: expected exactly one active fixed price.')->assertFailed();
    }

    public function test_it_fails_without_network_outside_sandbox_or_without_token(): void
    {
        Http::fake();
        config(['polar.server' => 'production']);
        $this->artisan('kassa:check-prices')->expectsOutput('This check only runs with POLAR_SERVER=sandbox.')->assertFailed();

        config(['polar.server' => 'sandbox', 'polar.access_token' => null]);
        $this->artisan('kassa:check-prices')->expectsOutput('Set POLAR_ACCESS_TOKEN to a sandbox token with products:read scope.')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_it_fails_explicitly_when_there_is_no_catalog_to_check(): void
    {
        Http::fake();
        config(['kassa.plans' => []]);

        $this->artisan('kassa:check-prices')->expectsOutput('No Kassa product IDs are configured; nothing was checked.')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_it_reports_unauthorized_catalog_access_without_echoing_provider_body(): void
    {
        $this->setPlans();
        $this->fakePolar('v1/products/'.self::MONTH, ['detail' => 'do-not-display'], 403);

        $this->artisan('kassa:check-prices')
            ->expectsOutput('pro / monthly: Polar Sandbox returned HTTP 403; check the product ID and token scope.')
            ->doesntExpectOutput('do-not-display')
            ->assertFailed();
    }

    private function setPlans(bool $withYear = false): void
    {
        $plan = ['key' => 'pro', 'name' => 'Pro', 'monthly' => ['product_id' => self::MONTH, 'price' => '$29']];
        if ($withYear) {
            $plan['yearly'] = ['product_id' => self::YEAR, 'price' => 'EUR 290.00'];
        }

        config(['kassa.plans' => [$plan, ['key' => 'empty', 'name' => 'Hidden', 'monthly' => ['product_id' => null]]]]);
    }

    private function fakeProducts(array $month, ?array $year = null): void
    {
        $responses = ['https://sandbox-api.polar.sh/v1/products/'.self::MONTH => Http::response($month)];
        if ($year !== null) {
            $responses['https://sandbox-api.polar.sh/v1/products/'.self::YEAR] = Http::response($year);
        }
        Http::fake($responses);
    }

    private function product(string $id, int $amount, string $interval = 'month', string $currency = 'usd'): array
    {
        return ['id' => $id, 'is_archived' => false, 'recurring_interval' => $interval, 'recurring_interval_count' => 1,
            'prices' => [['amount_type' => 'fixed', 'price_currency' => $currency, 'price_amount' => $amount, 'is_archived' => false]]];
    }
}
