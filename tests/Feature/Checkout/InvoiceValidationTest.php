<?php

namespace Tests\Feature\Checkout;

use App\Livewire\Invoice\RequestForm;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class InvoiceValidationTest extends CheckoutTestCase
{
    use BuildsVoucherOrders;

    public function test_a_blank_form_reports_the_required_fields(): void
    {
        $order = $this->voucherOrder('es');

        Livewire::test(RequestForm::class, ['order' => $order])
            ->call('submit')
            ->assertHasErrors(['legalName', 'rfc', 'taxRegime', 'postalCode', 'cfdiUse'])
            ->assertSee(__('checkout.invoice.errors.legal_name'));
    }

    public function test_invalid_rfc_formats_are_rejected_with_a_localized_message(): void
    {
        $order = $this->voucherOrder('es');

        foreach (['ABC991301AB1', 'AB010101AB1', 'ABC010101AB!', 'ABCD010101AB'] as $invalidRfc) {
            RateLimiter::clear('invoice-request:order:'.$order->id);
            RateLimiter::clear('invoice-request:ip:127.0.0.1');

            $this->withValidFiscalData(Livewire::test(RequestForm::class, ['order' => $order]))
                ->set('rfc', $invalidRfc)
                ->call('submit')
                ->assertHasErrors('rfc')
                ->assertSee(__('checkout.invoice.errors.rfc'));
        }

        $this->assertNull($order->fresh()->invoice_requested_at);
    }

    public function test_a_lowercase_rfc_is_normalized_before_validation(): void
    {
        $order = $this->voucherOrder('es');

        $this->withValidFiscalData(Livewire::test(RequestForm::class, ['order' => $order]))
            ->set('rfc', 'fdl010101ab1')
            ->set('invoiceEmail', 'not-an-email')
            ->call('submit')
            ->assertHasErrors('invoiceEmail')
            ->assertSet('rfc', 'FDL010101AB1');
    }

    public function test_tampered_tax_regime_and_cfdi_values_are_rejected(): void
    {
        $order = $this->voucherOrder('es');

        $this->withValidFiscalData(Livewire::test(RequestForm::class, ['order' => $order]))
            ->set('taxRegime', '999')
            ->set('cfdiUse', 'X99')
            ->call('submit')
            ->assertHasErrors(['taxRegime', 'cfdiUse'])
            ->assertSee(__('checkout.invoice.errors.tax_regime'))
            ->assertSee(__('checkout.invoice.errors.cfdi_use'));

        $this->assertNull($order->fresh()->invoice_requested_at);
    }

    public function test_the_postal_code_must_have_exactly_five_digits(): void
    {
        Mail::fake();
        config(['site.billing_email' => 'billing@example.com']);

        $order = $this->voucherOrder('es');

        $component = $this->withValidFiscalData(Livewire::test(RequestForm::class, ['order' => $order]))
            ->set('postalCode', '1234')
            ->call('submit')
            ->assertHasErrors('postalCode')
            ->assertSee(__('checkout.invoice.errors.postal_code'));

        $component
            ->set('postalCode', '12345')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertNotNull($order->fresh()->invoice_requested_at);
    }

    public function test_an_invalid_invoice_email_is_rejected(): void
    {
        $order = $this->voucherOrder('es');

        $this->withValidFiscalData(Livewire::test(RequestForm::class, ['order' => $order]))
            ->set('invoiceEmail', 'not-an-email')
            ->call('submit')
            ->assertHasErrors('invoiceEmail')
            ->assertSee(__('checkout.invoice.errors.email'));
    }

    private function withValidFiscalData(Testable $component): Testable
    {
        return $component
            ->set('legalName', 'Facturacion L10 SA de CV')
            ->set('rfc', 'FDL010101AB1')
            ->set('taxRegime', '626')
            ->set('postalCode', '77500')
            ->set('cfdiUse', 'G03')
            ->set('invoiceEmail', 'factura@example.com');
    }
}
