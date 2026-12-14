<?php

namespace Kassakit\BillingPortal;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<int, Plan>
 */
final class Plans implements IteratorAggregate
{
    /**
     * @param  array<int, Plan>  $plans
     */
    public function __construct(private readonly array $plans) {}

    /**
     * @param  array<int, array<string, mixed>>  $config
     */
    public static function fromConfig(array $config): self
    {
        $plans = array_map(fn (array $plan) => Plan::fromArray($plan), array_values($config));

        // Hide plans that have no product id for any interval (not configured yet).
        return new self(array_values(array_filter($plans, fn (Plan $plan) => $plan->prices !== [])));
    }

    public function find(string $key): ?Plan
    {
        foreach ($this->plans as $plan) {
            if ($plan->key === $key) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * The plan and interval a Polar product id belongs to.
     *
     * @return array{0: Plan, 1: string}|null
     */
    public function forProduct(?string $productId): ?array
    {
        if ($productId === null || $productId === '') {
            return null;
        }

        foreach ($this->plans as $plan) {
            if ($interval = $plan->intervalFor($productId)) {
                return [$plan, $interval];
            }
        }

        return null;
    }

    public function hasInterval(string $interval): bool
    {
        foreach ($this->plans as $plan) {
            if ($plan->offers($interval)) {
                return true;
            }
        }

        return false;
    }

    public function isEmpty(): bool
    {
        return $this->plans === [];
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->plans);
    }
}
