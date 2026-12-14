<?php

namespace Kassakit\BillingPortal;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Kassa
{
    /**
     * Custom resolver for the billable model (for example a team).
     */
    protected static ?Closure $billableResolver = null;

    /**
     * Bill something other than the signed-in user, such as their current team.
     *
     *     Kassa::resolveBillableUsing(fn (Request $request) => $request->user()->currentTeam);
     */
    public static function resolveBillableUsing(?Closure $callback): void
    {
        static::$billableResolver = $callback;
    }

    /**
     * The billable model for the current request.
     */
    public static function billable(Request $request): ?Model
    {
        $billable = static::$billableResolver
            ? call_user_func(static::$billableResolver, $request)
            : $request->user();

        return $billable instanceof Model ? $billable : null;
    }

    /**
     * The configured plans.
     */
    public static function plans(): Plans
    {
        return Plans::fromConfig((array) config('kassa.plans', []));
    }

    /**
     * Whether a subscription is set to end at the close of its current period.
     *
     * Polar keeps a subscription "active" with cancel_at_period_end = true until the
     * period ends, so the status alone is not enough to tell.
     */
    public static function endsAtPeriodEnd(?Model $subscription): bool
    {
        if ($subscription === null || ! $subscription->valid()) {
            return false;
        }

        return (bool) $subscription->cancel_at_period_end || $subscription->onGracePeriod();
    }

    /**
     * The subscription type the portal manages.
     */
    public static function subscriptionType(): string
    {
        return (string) config('kassa.subscription_type', 'default');
    }
}
