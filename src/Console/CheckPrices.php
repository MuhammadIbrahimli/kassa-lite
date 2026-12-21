<?php

namespace Kassakit\BillingPortal\Console;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Kassakit\BillingPortal\Plans;

final class CheckPrices extends Command
{
    protected $signature = 'kassa:check-prices';

    protected $description = 'Compare displayed Kassa subscription prices with the Polar Sandbox catalog';

    public function handle(): int
    {
        if (config('polar.server') !== 'sandbox') {
            $this->error('This check only runs with POLAR_SERVER=sandbox.');

            return self::FAILURE;
        }

        $token = config('polar.access_token');
        if (! is_string($token) || trim($token) === '') {
            $this->error('Set POLAR_ACCESS_TOKEN to a sandbox token with products:read scope.');

            return self::FAILURE;
        }

        try {
            $plans = Plans::fromConfig(config('kassa.plans', []));
        } catch (InvalidArgumentException|\TypeError) {
            $this->error('Check the plan definitions in config/kassa.php.');

            return self::FAILURE;
        }

        if ($plans->isEmpty()) {
            $this->error('No Kassa product IDs are configured; nothing was checked.');

            return self::FAILURE;
        }

        $failed = false;
        $checked = 0;
        foreach ($plans as $plan) {
            foreach ($plan->prices as $interval => $price) {
                $problem = $this->check($token, $interval, $price['product_id'], $price['price']);
                if ($problem !== null) {
                    $this->error($plan->key.' / '.$interval.': '.$problem);
                    $failed = true;
                } else {
                    $checked++;
                }
            }
        }

        if ($failed) {
            return self::FAILURE;
        }

        $this->info("Verified {$checked} Kassa price(s) against Polar Sandbox.");

        return self::SUCCESS;
    }

    private function check(string $token, string $interval, string $id, ?string $label): ?string
    {
        $display = $this->displayAmount($label);
        if ($display === null) {
            return 'Cannot verify this label. Use a plain USD or EUR amount, e.g. $29 or EUR 29.00.';
        }

        if (! preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $id)) {
            return 'Expected a Polar product UUID.';
        }

        try {
            $response = Http::withToken($token)->acceptJson()->withHeaders(['Polar-Version' => '2026-10'])
                ->withoutRedirecting()->connectTimeout(3)->timeout(10)
                ->get('https://sandbox-api.polar.sh/v1/products/'.$id);
        } catch (ConnectionException) {
            return 'Could not reach Polar Sandbox.';
        }

        if (! $response->successful()) {
            return 'Polar Sandbox returned HTTP '.$response->status().'; check the product ID and token scope.';
        }

        $product = $response->json();
        if (! is_array($product) || ($product['id'] ?? null) !== strtolower($id) || ($product['is_archived'] ?? null) !== false) {
            return 'Polar did not return the expected active product.';
        }

        $expectedInterval = $interval === 'monthly' ? 'month' : 'year';
        if (($product['recurring_interval'] ?? null) !== $expectedInterval || ($product['recurring_interval_count'] ?? null) !== 1) {
            return 'Polar billing interval does not match this plan.';
        }

        if (! is_array($product['prices'] ?? null)) {
            return 'Polar returned no usable price list.';
        }

        $active = [];
        foreach ($product['prices'] as $price) {
            if (! is_array($price) || ! is_bool($price['is_archived'] ?? null)) {
                return 'Polar returned an incomplete price.';
            }

            if (! $price['is_archived']) {
                $active[] = $price;
            }
        }

        $price = $active[0] ?? [];
        if (count($active) !== 1 || ($price['amount_type'] ?? null) !== 'fixed'
            || ! is_string($price['price_currency'] ?? null)
            || ! is_int($price['price_amount'] ?? null) || $price['price_amount'] < 0) {
            return 'Cannot verify pricing: expected exactly one active fixed price.';
        }

        [$currency, $amount] = $display;
        $remoteCurrency = strtoupper($price['price_currency']);
        if ($currency !== $remoteCurrency || $amount !== $price['price_amount']) {
            return 'Label '.sprintf('%s %.2f', $currency, $amount / 100)
                .' differs from Polar '.sprintf('%s %.2f', $remoteCurrency, $price['price_amount'] / 100).'.';
        }

        return null;
    }

    /** @return array{string, int}|null */
    private function displayAmount(?string $label): ?array
    {
        if (! preg_match('/\A(\$|€|USD +|EUR +)([0-9]{1,7})(?:\.([0-9]{2}))?\z/u', trim($label ?? ''), $parts)) {
            return null;
        }

        $currency = in_array(trim($parts[1]), ['$', 'USD'], true) ? 'USD' : 'EUR';

        return [$currency, (int) $parts[2] * 100 + (int) ($parts[3] ?? 0)];
    }
}
