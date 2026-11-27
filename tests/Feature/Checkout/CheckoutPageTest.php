<?php

namespace Tests\Feature\Checkout;

use App\Livewire\Checkout\Page;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart;
use App\Services\Checkout\CheckoutWarnings;
use App\Services\Currency;
use Livewire\Livewire;

class CheckoutPageTest extends CheckoutTestCase
{
    public function test_checkout_page_redirects_to_the_cart_when_empty(): void
    {
        $this->get('/es/checkout')
            ->assertRedirect(route('cart', ['locale' => 'es']));
    }

    public function test_checkout_page_shows_contact_fields_summary_and_warnings(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);

        $this->addCart($departure, [$adult->id => 2]);

        $this->get('/es/checkout')
            ->assertOk()
            ->assertSee('Datos de contacto')
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('3,000.00 MXN')
            ->assertSee('Acepto los términos y condiciones')
            ->assertSee('Las tarifas nacionales requieren presentar identificación oficial')
            ->assertSee('Pagar con tarjeta')
            ->assertSee('wire:model="acceptedWarnings"', false);
    }

    public function test_checkout_prefills_the_signed_in_user(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create([
            'name' => 'Ana Prefill',
            'email' => 'prefill@example.com',
        ]);

        $this->actingAs($user)
            ->get('/es/checkout')
            ->assertOk()
            ->assertSee('Ana Prefill')
            ->assertSee('prefill@example.com');
    }

    public function test_checkout_requires_terms_and_mandatory_warnings(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', false)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasErrors(['terms']);

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', true)
            ->set('acceptedWarnings', [])
            ->call('submit')
            ->assertHasErrors(['acceptedWarnings']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_blocks_a_cart_with_a_capacity_notice(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 2]);
        $departure->update(['capacity' => 1]);

        $this->get('/es/checkout')
            ->assertOk()
            ->assertSee('Una de tus reservas ya no está disponible');

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasErrors(['checkout']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_guest_still_types_the_phone(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $this->get('/es/checkout')
            ->assertOk()
            ->assertSee('id="checkout-phone"', false);
    }

    public function test_checkout_shows_the_account_phone_as_read_only_with_a_change_toggle(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create(['phone' => '+529981234567']);

        $this->actingAs($user)
            ->get('/es/checkout')
            ->assertOk()
            ->assertSee('+529981234567')
            ->assertSee(__('checkout.phone_change', [], 'es'))
            ->assertDontSee('id="checkout-phone"', false);
    }

    public function test_checkout_saves_a_missing_phone_to_the_account_after_a_successful_submit(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create(['phone' => null]);
        $this->actingAs($user);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 (998) 123-4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('https://checkout.stripe.test/cs_test_1');

        $this->assertSame('+529981234567', $user->fresh()->phone);
    }

    public function test_checkout_does_not_save_the_phone_when_validation_fails(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create(['phone' => null]);
        $this->actingAs($user);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 (998) 123-4567')
            ->set('terms', false)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasErrors(['terms']);

        $this->assertNull($user->fresh()->phone);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_does_not_save_the_phone_when_stripe_fails(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create(['phone' => null]);
        $this->actingAs($user);
        $this->stripe->failCreateSession = true;

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 (998) 123-4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasErrors(['checkout']);

        $this->assertNull($user->fresh()->phone);
    }

    public function test_editing_the_account_phone_does_not_overwrite_it_without_consent(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create(['phone' => '+521111111111']);
        $this->actingAs($user);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->assertSet('accountHasPhone', true)
            ->call('editPhone')
            ->assertSet('editingPhone', true)
            ->set('phone', '+52 998 000 0000')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('https://checkout.stripe.test/cs_test_1');

        $this->assertSame('+521111111111', $user->fresh()->phone);
        $this->assertSame('+52 998 000 0000', Order::query()->firstOrFail()->contact_phone);
    }

    public function test_the_customer_can_choose_to_save_the_edited_phone(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $user = User::factory()->create(['phone' => '+521111111111']);
        $this->actingAs($user);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->call('editPhone')
            ->set('phone', '+52 (998) 000-0000')
            ->set('savePhoneToAccount', true)
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('https://checkout.stripe.test/cs_test_1');

        $this->assertSame('+529980000000', $user->fresh()->phone);
    }

    public function test_checkout_redirects_the_browser_to_the_stripe_session(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('https://checkout.stripe.test/cs_test_1');

        $this->assertSame(1, Order::query()->count());
    }
}
