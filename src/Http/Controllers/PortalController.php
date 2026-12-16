<?php

namespace Kassakit\BillingPortal\Http\Controllers;

use Danestves\LaravelPolar\Exceptions\PolarApiError;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Kassakit\BillingPortal\Kassa;
use Kassakit\BillingPortal\Plan;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PortalController extends Controller
{
    /**
     * The billing portal page.
     */
    public function show(Request $request): View
    {
        $billable = $this->billable($request);
        $plans = Kassa::plans();
        $subscription = $billable->subscription(Kassa::subscriptionType());
        $current = $subscription ? $plans->forProduct($subscription->product_id) : null;


        return view('kassa::portal', [
            'billable' => $billable,
            'plans' => $plans,
            'subscription' => $subscription && $subscription->valid() ? $subscription : null,
            'pastSubscription' => $subscription && ! $subscription->valid() ? $subscription : null,
            'currentPlan' => $current[0] ?? null,
            'currentInterval' => $current[1] ?? null,
            'defaultInterval' => $current[1] ?? ($plans->hasInterval('monthly') ? 'monthly' : 'yearly'),
        ]);
    }

    /**
     * Start a Polar checkout for a plan.
     */
    public function subscribe(Request $request): Response
    {
        $billable = $this->billable($request);
        [$plan, $interval] = $this->validatedPlan($request);

        $subscription = $billable->subscription(Kassa::subscriptionType());

        if ($subscription && $subscription->valid()) {
            // Kassa Lite has no plan changes; the full Kassa swaps here.
            return redirect()->route('kassa.show')->with('kassa.status', __('kassa::portal.already_subscribed'));
        }

        return $this->attempt(function () use ($billable, $plan, $interval) {
            $checkout = $billable->subscribe($plan->productId($interval), Kassa::subscriptionType())
                ->withSuccessUrl(route('kassa.success').'?checkout_id={CHECKOUT_ID}')
                ->withReturnUrl(route('kassa.show'));

            return redirect()->away($this->withCheckoutLocale($checkout->url()), 303);
        });
    }

    /**
     * Polar sends the customer back here after a successful checkout.
     */
    public function success(Request $request): RedirectResponse
    {
        $billable = $this->billable($request);
        $checkoutId = (string) $request->query('checkout_id', '');

        if ($checkoutId !== '' && preg_match('/^[0-9a-fA-F-]{36}$/', $checkoutId)) {
            try {
                $billable->syncCheckout($checkoutId);
            } catch (Throwable $e) {
                // Webhooks will still deliver the subscription; this only speeds it up.
                Log::warning('Kassa: could not sync checkout '.$checkoutId.': '.$e->getMessage());
            }
        }

        return redirect()->route('kassa.show')->with('kassa.status', __('kassa::portal.thanks'));
    }

    /**
     * @return Model&\Danestves\LaravelPolar\Billable
     */
    protected function billable(Request $request): Model
    {
        $billable = Kassa::billable($request);

        abort_if($billable === null || ! method_exists($billable, 'subscription'), 403);

        return $billable;
    }

    /**
     * @return array{0: Plan, 1: string}
     */
    protected function validatedPlan(Request $request): array
    {
        $plans = Kassa::plans();

        $data = $request->validate([
            'plan' => ['required', 'string'],
            'interval' => ['required', Rule::in(Plan::INTERVALS)],
        ]);

        $plan = $plans->find($data['plan']);

        if (! $plan || ! $plan->offers($data['interval'])) {
            abort(422, __('kassa::portal.unknown_plan'));
        }

        return [$plan, $data['interval']];
    }

    /**
     * Open Polar's checkout in the language the portal is shown in, when Polar offers it.
     */
    protected function withCheckoutLocale(string $url): string
    {
        $locale = Kassa::checkoutLocale(app()->getLocale());

        if ($locale === null) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'locale='.rawurlencode($locale);
    }

    /**
     * Run a Polar call and turn API errors into a friendly message.
     */
    protected function attempt(callable $callback): Response
    {
        try {
            return $callback();
        } catch (PolarApiError $e) {
            Log::error('Kassa: Polar API error: '.$e->getMessage());

            return redirect()->route('kassa.show')->with('kassa.error', __('kassa::portal.polar_error'));
        }
    }
}
