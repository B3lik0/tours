<?php

namespace Tests\Feature\Checkout;

use App\Livewire\Invoice\RequestForm;
use App\Mail\InvoiceRequestMail;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;
use Tests\Feature\Mail\MailTestCase;

class InvoiceRequestTest extends MailTestCase
{
    use BuildsVoucherOrders;

    private const LEGAL_NAME = 'Facturacion L10 SA de CV';

    private const RFC = 'FDL010101AB1';

    private const INVOICE_EMAIL = 'factura@example.com';

    public function test_a_valid_request_sends_one_email_and_marks_the_order(): void
    {
        $this->configureBilling();
        Mail::fake();
        $handler = $this->captureLogs();

        $order = $this->voucherOrder('es');

        $this->makeForm($order)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee($order->booking_code)
            ->assertSee(self::INVOICE_EMAIL)
            ->assertDontSee(self::LEGAL_NAME)
            ->assertDontSee(self::RFC);

        $order->refresh();

        $this->assertNotNull($order->invoice_requested_at);

        Mail::assertSent(InvoiceRequestMail::class, 1);
        Mail::assertOutgoingCount(1);

        $mail = Mail::sent(InvoiceRequestMail::class)->sole();

        $this->assertTrue($mail->hasTo('billing@example.com'));
        $this->assertTrue($mail->hasReplyTo(self::INVOICE_EMAIL));
        $this->assertSame(self::LEGAL_NAME, $mail->data->legalName);
        $this->assertSame(self::RFC, $mail->data->rfc);
        $this->assertSame('601', $mail->data->taxRegimeCode);
        $this->assertSame('77500', $mail->data->postalCode);
        $this->assertSame('G03', $mail->data->cfdiUseCode);
        $this->assertSame(self::INVOICE_EMAIL, $mail->data->email);

        $this->assertFiscalDataIsNotStored(self::LEGAL_NAME, self::RFC);
        $this->assertSame([], $handler->getRecords());
    }

    public function test_a_second_sequential_submit_sends_no_second_email(): void
    {
        $this->configureBilling();
        Mail::fake();

        $order = $this->voucherOrder('es');

        $first = $this->makeForm($order);
        $second = $this->makeForm($order);

        $first->call('submit')->assertHasNoErrors();

        $second->call('submit')
            ->assertSee(__('checkout.invoice.requested_title'))
            ->assertDontSee(__('checkout.invoice.submit'));

        Mail::assertSent(InvoiceRequestMail::class, 1);
        $this->assertNotNull($order->fresh()->invoice_requested_at);
    }

    public function test_a_mail_failure_releases_the_claim_and_allows_a_retry(): void
    {
        $this->configureBilling();
        $mailManager = $this->app['mail.manager'];
        $this->fakeFailingMailer();
        $handler = $this->captureLogs();

        $order = $this->voucherOrder('es');
        $component = $this->makeForm($order);

        $component->call('submit')
            ->assertHasErrors('invoice')
            ->assertSee(__('checkout.invoice.errors.failed'));

        $this->assertNull($order->fresh()->invoice_requested_at);
        $this->assertTrue($handler->hasErrorRecords());
        $this->assertLogsDoNotContainFiscalData($handler);

        $this->app->instance('mail.manager', $mailManager);
        Facade::clearResolvedInstance('mail.manager');
        Mail::fake();

        $component->call('submit')
            ->assertHasNoErrors()
            ->assertSee(__('checkout.invoice.sent_title'));

        $this->assertNotNull($order->fresh()->invoice_requested_at);
        Mail::assertSent(InvoiceRequestMail::class, 1);
    }

    public function test_without_a_billing_mailbox_the_claim_is_released_and_a_warning_is_logged(): void
    {
        config(['site.billing_email' => '', 'mail.internal_to' => '']);
        Mail::fake();
        $handler = $this->captureLogs();

        $order = $this->voucherOrder('es');

        $this->makeForm($order)
            ->call('submit')
            ->assertHasErrors('invoice')
            ->assertSee(__('checkout.invoice.errors.failed'));

        $this->assertNull($order->fresh()->invoice_requested_at);
        Mail::assertNothingSent();
        $this->assertTrue($handler->hasWarningRecords());
        $this->assertLogsDoNotContainFiscalData($handler);
    }

    public function test_the_billing_mailbox_falls_back_to_the_internal_mailbox_then_the_config(): void
    {
        Mail::fake();

        SiteSetting::create(['key' => 'billing_email', 'value' => 'facturas@example.com']);
        SiteSetting::create(['key' => 'internal_notice_email', 'value' => 'avisos@example.com']);
        config(['mail.internal_to' => 'equipo@example.com']);

        $first = $this->voucherOrder('es');
        $this->makeForm($first)->call('submit')->assertHasNoErrors();

        SiteSetting::query()->whereKey('billing_email')->firstOrFail()->update(['value' => '']);

        $second = $this->voucherOrder('es');
        $this->makeForm($second)->call('submit')->assertHasNoErrors();

        SiteSetting::query()->whereKey('internal_notice_email')->firstOrFail()->update(['value' => '']);

        $third = $this->voucherOrder('es');
        $this->makeForm($third)->call('submit')->assertHasNoErrors();

        $sent = Mail::sent(InvoiceRequestMail::class);

        $this->assertCount(3, $sent);
        $this->assertTrue($sent->filter(fn (InvoiceRequestMail $mail): bool => $mail->hasTo('facturas@example.com'))->count() === 1);
        $this->assertTrue($sent->filter(fn (InvoiceRequestMail $mail): bool => $mail->hasTo('avisos@example.com'))->count() === 1);
        $this->assertTrue($sent->filter(fn (InvoiceRequestMail $mail): bool => $mail->hasTo('equipo@example.com'))->count() === 1);
    }

    public function test_invoice_submissions_are_limited_per_order(): void
    {
        $this->configureBilling();
        Mail::fake();

        $order = $this->voucherOrder('es');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->makeForm($order)
                ->set('rfc', 'invalid')
                ->call('submit')
                ->assertHasErrors('rfc');
        }

        $this->makeForm($order)
            ->set('rfc', 'invalid')
            ->call('submit')
            ->assertHasErrors('invoice')
            ->assertSee(__('checkout.invoice.errors.rate_limited'));

        $this->assertNull($order->fresh()->invoice_requested_at);
        Mail::assertNothingSent();
    }

    public function test_invoice_submissions_are_limited_per_ip(): void
    {
        $this->configureBilling();

        $order = $this->voucherOrder('es');

        for ($attempt = 1; $attempt <= 15; $attempt++) {
            RateLimiter::hit('invoice-request:ip:127.0.0.1', 3600);
        }

        $this->makeForm($order)
            ->set('rfc', 'invalid')
            ->call('submit')
            ->assertHasErrors('invoice')
            ->assertSee(__('checkout.invoice.errors.rate_limited'));
    }

    private function makeForm(Order $order): Testable
    {
        return Livewire::test(RequestForm::class, ['order' => $order])
            ->set('legalName', self::LEGAL_NAME)
            ->set('rfc', strtolower(self::RFC))
            ->set('taxRegime', '601')
            ->set('postalCode', '77500')
            ->set('cfdiUse', 'G03')
            ->set('invoiceEmail', self::INVOICE_EMAIL);
    }

    private function configureBilling(): void
    {
        config([
            'site.billing_email' => 'billing@example.com',
            'mail.internal_to' => 'internal@example.com',
        ]);
    }

    private function captureLogs(): TestHandler
    {
        $handler = new TestHandler;
        $logger = new Logger('invoice_test', [$handler]);

        app('log')->extend('invoice_test', fn (): Logger => $logger);

        config([
            'logging.channels.invoice_test' => ['driver' => 'invoice_test'],
            'logging.default' => 'invoice_test',
        ]);

        app('log')->forgetChannel('invoice_test');

        return $handler;
    }

    private function assertLogsDoNotContainFiscalData(TestHandler $handler): void
    {
        $records = json_encode($handler->getRecords(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString(self::RFC, $records);
        $this->assertStringNotContainsString(self::LEGAL_NAME, $records);
    }

    private function assertFiscalDataIsNotStored(string $legalName, string $rfc): void
    {
        foreach (['order', 'audit_log', 'sessions'] as $table) {
            foreach (DB::table($table)->get() as $row) {
                $stored = json_encode((array) $row, JSON_THROW_ON_ERROR);

                $this->assertStringNotContainsString($rfc, $stored, "The RFC was found in {$table}.");
                $this->assertStringNotContainsString($legalName, $stored, "The legal name was found in {$table}.");
            }
        }
    }
}
