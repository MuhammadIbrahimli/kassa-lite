<?php

namespace Kassakit\BillingPortal;

use InvalidArgumentException;

final class Plan
{
    public const INTERVALS = ['monthly', 'yearly'];

    /**
     * @param  array<int, string>  $features
     * @param  array<string, array{product_id: string|null, price: string|null}>  $prices
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly ?string $description,
        public readonly array $features,
        public readonly array $prices,
        public readonly bool $highlight = false,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromArray(array $config): self
    {
        if (empty($config['key']) || empty($config['name'])) {
            throw new InvalidArgumentException('Every Kassa plan needs a "key" and a "name".');
        }

        $prices = [];

        foreach (self::INTERVALS as $interval) {
            if (! isset($config[$interval]) || ! is_array($config[$interval])) {
                continue;
            }

            $productId = $config[$interval]['product_id'] ?? null;

            if (! is_string($productId) || $productId === '') {
                continue;
            }

            $prices[$interval] = [
                'product_id' => $productId,
                'price' => isset($config[$interval]['price']) ? (string) $config[$interval]['price'] : null,
            ];
        }

        return new self(
            key: (string) $config['key'],
            name: (string) $config['name'],
            description: isset($config['description']) ? (string) $config['description'] : null,
            features: array_values(array_map('strval', (array) ($config['features'] ?? []))),
            prices: $prices,
            highlight: (bool) ($config['highlight'] ?? false),
        );
    }

    public function offers(string $interval): bool
    {
        return isset($this->prices[$interval]);
    }

    public function productId(string $interval): ?string
    {
        return $this->prices[$interval]['product_id'] ?? null;
    }

    public function price(string $interval): ?string
    {
        return $this->prices[$interval]['price'] ?? null;
    }

    /**
     * The interval a product id belongs to, or null if it is not one of this plan's.
     */
    public function intervalFor(string $productId): ?string
    {
        foreach ($this->prices as $interval => $price) {
            if ($price['product_id'] === $productId) {
                return $interval;
            }
        }

        return null;
    }
}
