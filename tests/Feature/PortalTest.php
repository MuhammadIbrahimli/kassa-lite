<?php

namespace Kassakit\BillingPortal\Tests\Feature;

use Danestves\LaravelPolar\Subscription;
use Illuminate\Support\Facades\Http;
use Kassakit\BillingPortal\Kassa;
use Kassakit\BillingPortal\Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_guests_are_sent_to_login(): void
    {
        $this->app['router']->get('/login', fn () => 'login')->name('login');

        $this->get('/billing')->assertRedirect('/login');
    }

    public function test_portal_lists_configured_plans_only(): void
    {
        $this->actingAs($this->user())
            ->get('/billing')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('$9')
            ->assertSee('$90')
            ->assertSee('$29')
            ->assertDontSee('Not configured')
            ->assertSee('Choose a plan');
    }

    public function test_portal_is_translated(): void
    {
        app()->setLocale('az');

        $this->actingAs($this->user())->get('/billing')->assertOk()->assertSee('Tarif seçin');

        app()->setLocale('ru');

        $this->actingAs($this->user())->get('/billing')->assertOk()->assertSee('Выберите тариф');
    }

    public function test_subscribe_redirects_to_polar_checkout(): void
    {
        $this->fakePolar('v1/checkouts/', $this->polarFixture('Checkout', ['url' => 'https://sandbox.polar.sh/checkout/abc']), 201);

        $this->actingAs($this->user())
            ->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'yearly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/abc');

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains($request->url(), '/v1/checkouts/')
                && $body['products'] === ['prod_starter_y']
                && str_contains($body['success_url'], '/billing/success?checkout_id={CHECKOUT_ID}');
        });
    }

    public function test_checkout_opens_in_the_app_language_when_polar_offers_it(): void
    {
        $this->fakePolar('v1/checkouts/', $this->polarFixture('Checkout', ['url' => 'https://sandbox.polar.sh/checkout/abc']), 201);
        $user = $this->user();

        app()->setLocale('es');
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'monthly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/abc?locale=es');

        app()->setLocale('pt_BR');
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'monthly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/abc?locale=pt-BR');

        // English (most apps' default) and languages Polar has no checkout for: the browser decides.
        app()->setLocale('en');
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'monthly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/abc');

        app()->setLocale('az');
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'monthly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/abc');

        config(['kassa.checkout_locale' => false]);
        app()->setLocale('es');
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'monthly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/abc');
    }

    public function test_subscribe_rejects_unknown_plan_or_interval(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'nope', 'interval' => 'monthly'])->assertStatus(422);
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'yearly'])->assertStatus(422);
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'weekly'])->assertSessionHasErrors('interval');

        Http::assertNothingSent();
    }

    public function test_polar_errors_become_a_friendly_message(): void
    {
        $this->fakePolar('v1/checkouts/', ['detail' => 'Product not found'], 404);

        $this->actingAs($this->user())
            ->post('/billing/subscribe', ['plan' => 'starter', 'interval' => 'monthly'])
            ->assertRedirect('/billing')
            ->assertSessionHas('kassa.error');
    }

    public function test_active_subscription_is_shown_without_paid_actions(): void
    {
        $user = $this->user();
        Subscription::factory()->active()->create([
            'billable_type' => $user->getMorphClass(), 'billable_id' => $user->id,
            'type' => 'default', 'polar_id' => 'sub_1', 'product_id' => 'prod_starter_m',
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($user)->get('/billing')
            ->assertOk()->assertSee('Active')
            ->assertDontSee('Cancel subscription')->assertDontSee('Invoices')->assertDontSee('<h2>Choose a plan</h2>', false);

        $this->actingAs($user)->post('/billing/swap', ['plan' => 'pro', 'interval' => 'monthly'])->assertNotFound();
        $this->actingAs($user)->post('/billing/cancel')->assertNotFound();
    }

    public function test_subscribe_while_subscribed_does_not_start_a_new_checkout(): void
    {
        $user = $this->user();
        Subscription::factory()->active()->create([
            'billable_type' => $user->getMorphClass(), 'billable_id' => $user->id,
            'type' => 'default', 'polar_id' => 'sub_2', 'product_id' => 'prod_starter_m',
        ]);

        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'monthly'])
            ->assertRedirect('/billing')->assertSessionHas('kassa.status', 'You already have a subscription.');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/v1/checkouts/'));
    }

    public function test_billable_can_be_a_custom_model(): void
    {
        $owner = $this->user();
        $team = $this->user(['name' => 'Team account']);

        Kassa::resolveBillableUsing(fn ($request) => $team);

        $this->fakePolar('v1/checkouts/', $this->polarFixture('Checkout', ['url' => 'https://sandbox.polar.sh/checkout/team']), 201);

        $this->actingAs($owner)->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'monthly'])
            ->assertRedirect('https://sandbox.polar.sh/checkout/team');

        Http::assertSent(fn ($r) => str_contains($r->url(), '/v1/checkouts/')
            && str_contains(json_encode($r->data()), (string) $team->id));
    }

    public function test_subscribed_middleware(): void
    {
        $this->app['router']->middleware(['web', 'auth', 'kassa.subscribed'])->get('/app', fn () => 'app');
        $this->app['router']->middleware(['web', 'auth', 'kassa.subscribed:pro'])->get('/pro', fn () => 'pro');

        $user = $this->user();

        $this->actingAs($user)->get('/app')->assertRedirect('/billing');
        $this->actingAs($user)->getJson('/app')->assertStatus(402);

        Subscription::factory()->active()->create([
            'billable_type' => $user->getMorphClass(), 'billable_id' => $user->id,
            'type' => 'default', 'product_id' => 'prod_starter_m',
        ]);

        $this->actingAs($user)->get('/app')->assertOk()->assertSee('app');
        $this->actingAs($user)->get('/pro')->assertRedirect('/billing');
    }
}
