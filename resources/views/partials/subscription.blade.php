@if ($subscription)
    <div class="k-card">
        <div class="k-row">
            <div>
                <h2>
                    {{ $currentPlan?->name ?? __('kassa::portal.current_plan') }}
                    @if ($currentInterval)
                        <span class="k-muted">· {{ __('kassa::portal.interval_'.$currentInterval) }}</span>
                    @endif
                </h2>
                @if (\Kassakit\BillingPortal\Kassa::endsAtPeriodEnd($subscription))
                    <span class="k-badge k-warn">{{ __('kassa::portal.status_cancelling') }}</span>
                    @if ($subscription->ends_at ?? $subscription->current_period_end)
                        <span class="k-muted">{{ __('kassa::portal.ends_on', ['date' => ($subscription->ends_at ?? $subscription->current_period_end)->translatedFormat('j F Y')]) }}</span>
                    @endif
                @elseif ($subscription->pastDue())
                    <span class="k-badge k-bad">{{ __('kassa::portal.status_past_due') }}</span>
                    <span class="k-muted">{{ __('kassa::portal.past_due_hint') }}</span>
                @elseif ($subscription->onTrial())
                    <span class="k-badge k-ok">{{ __('kassa::portal.status_trial') }}</span>
                    @if ($subscription->trialEndsAt())
                        <span class="k-muted">{{ __('kassa::portal.trial_ends_on', ['date' => $subscription->trialEndsAt()->translatedFormat('j F Y')]) }}</span>
                    @endif
                @else
                    <span class="k-badge k-ok">{{ __('kassa::portal.status_active') }}</span>
                    @if ($subscription->current_period_end)
                        <span class="k-muted">{{ __('kassa::portal.renews_on', ['date' => $subscription->current_period_end->translatedFormat('j F Y')]) }}</span>
                    @endif
                @endif
            </div>
        </div>
    </div>
@elseif ($pastSubscription)
    <div class="k-card">
        <h2>{{ __('kassa::portal.subscription_ended') }}</h2>
        <p class="k-muted" style="margin:0">{{ __('kassa::portal.choose_plan_again') }}</p>
    </div>
@endif
