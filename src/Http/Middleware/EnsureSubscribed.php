<?php

namespace Kassakit\BillingPortal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Kassakit\BillingPortal\Kassa;
use Symfony\Component\HttpFoundation\Response;

/**
 * Send customers without a valid subscription to the billing portal.
 *
 *     Route::middleware(['auth', 'kassa.subscribed'])->group(...);
 *     Route::middleware(['auth', 'kassa.subscribed:pro'])->group(...); // a specific plan
 */
class EnsureSubscribed
{
    public function handle(Request $request, Closure $next, ?string $planKey = null): Response
    {
        $billable = Kassa::billable($request);
        $type = Kassa::subscriptionType();

        $subscription = $billable && method_exists($billable, 'subscription')
            ? $billable->subscription($type)
            : null;

        $allowed = $subscription !== null && $subscription->valid();

        if ($allowed && $planKey !== null) {
            $match = Kassa::plans()->forProduct($subscription->product_id);
            $allowed = $match !== null && $match[0]->key === $planKey;
        }

        if ($allowed) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(402, __('kassa::portal.subscription_required'));
        }

        return redirect()->route('kassa.show')
            ->with('kassa.status', __('kassa::portal.subscription_required'));
    }
}
