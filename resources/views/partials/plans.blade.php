<div class="k-card">
    <h2>{{ $subscription ? __('kassa::portal.change_plan') : __('kassa::portal.choose_plan') }}</h2>

    @php($both = $plans->hasInterval('monthly') && $plans->hasInterval('yearly'))

    <div>
        <input class="k-radio" type="radio" name="k-interval" id="k-int-monthly" value="monthly" @checked($defaultInterval === 'monthly')>
        <input class="k-radio" type="radio" name="k-interval" id="k-int-yearly" value="yearly" @checked($defaultInterval === 'yearly')>

        @if ($both)
            <div class="k-toggle" role="radiogroup" aria-label="{{ __('kassa::portal.billing_interval') }}">
                <label for="k-int-monthly">{{ __('kassa::portal.interval_monthly') }}</label>
                <label for="k-int-yearly">{{ __('kassa::portal.interval_yearly') }}</label>
            </div>
        @endif

        <div class="k-plans">
            @foreach ($plans as $plan)
                <div class="k-card k-plan {{ $plan->highlight ? 'k-hl' : '' }}">
                    <div class="k-row">
                        <strong>{{ $plan->name }}</strong>
                        @if ($plan->highlight)
                            <span class="k-badge" style="color:var(--k-accent)">{{ __('kassa::portal.popular') }}</span>
                        @endif
                    </div>
                    @if ($plan->description)
                        <div class="k-muted">{{ $plan->description }}</div>
                    @endif

                    @foreach (['monthly' => 'k-m', 'yearly' => 'k-y'] as $interval => $class)
                        <div class="{{ $both ? $class : '' }}" @if (! $both && ! $plan->offers($interval)) hidden @endif>
                            @if ($plan->offers($interval))
                                <div class="k-price">
                                    {{ $plan->price($interval) }}
                                    <span class="k-muted" style="font-size:14px;font-weight:400">{{ __('kassa::portal.per_'.$interval) }}</span>
                                </div>
                                @php($isCurrent = $subscription && $subscription->product_id === $plan->productId($interval))
                                <form method="POST" action="{{ route('kassa.subscribe') }}">
                                    @csrf
                                    <input type="hidden" name="plan" value="{{ $plan->key }}">
                                    <input type="hidden" name="interval" value="{{ $interval }}">
                                    @if ($isCurrent)
                                        <button class="k-btn" type="button" disabled>{{ __('kassa::portal.current_plan') }}</button>
                                    @else
                                        <button class="k-btn {{ $plan->highlight || ! $subscription ? 'k-btn-primary' : '' }}" type="submit">
                                            {{ $subscription ? __('kassa::portal.switch') : __('kassa::portal.subscribe') }}
                                        </button>
                                    @endif
                                </form>
                            @else
                                <div class="k-muted">{{ __('kassa::portal.not_offered') }}</div>
                            @endif
                        </div>
                    @endforeach

                    @if ($plan->features)
                        <ul>
                            @foreach ($plan->features as $feature)
                                <li>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
