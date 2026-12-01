<?php

namespace Tests\Feature\Mail;

use App\Mail\OperationalAlertMail;
use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Models\SeveridadAlerta;
use App\Services\Alerts\OperationalAlert;
use App\Services\Content\SiteSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OperationalAlertServiceTest extends MailTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_an_alert_is_logged_stored_and_emailed(): void
    {
        Log::spy();

        app(OperationalAlert::class)->notify(
            'payment.paid_without_capacity',
            'Pago sin cupo',
            ['order_id' => 42, 'amount' => 150000, 'currency' => 'MXN'],
            'critical',
        );

        $record = OperationalAlertRecord::query()->sole();

        $this->assertSame('payment.paid_without_capacity', $record->code);
        $this->assertSame('critical', $record->severity);
        $this->assertSame('42', $record->dedupe_key);
        $this->assertSame(1, $record->occurrences);
        $this->assertNotNull($record->occurred_at);
        $this->assertNull($record->resolved_at);

        Log::shouldHaveReceived('log')
            ->withArgs(fn (string $level, string $message, array $context = []): bool => $level === 'critical'
                && $message === 'Operational alert: payment.paid_without_capacity'
                && ($context['code'] ?? null) === 'payment.paid_without_capacity'
                && ($context['context']['order_id'] ?? null) === 42)
            ->once();

        $sent = Mail::sent(OperationalAlertMail::class);
        $this->assertCount(1, $sent);

        /** @var OperationalAlertMail $mail */
        $mail = $sent->first();
        $this->assertTrue($mail->hasTo('team@example.com'));
        $this->assertSame('[Tours] Pago sin cupo', $mail->envelope()->subject);
        $this->assertStringContainsString('payment.paid_without_capacity', $mail->render());
        $this->assertStringContainsString('150000', $mail->render());
    }

    public function test_the_same_alert_only_emails_once_per_thirty_minutes(): void
    {
        $alerts = app(OperationalAlert::class);
        $context = ['refund_id' => 7, 'order_id' => 3];

        $alerts->notify('refund.failed', 'Refund failed', $context);
        $alerts->notify('refund.failed', 'Refund failed', $context);

        $record = OperationalAlertRecord::query()->sole();
        $this->assertSame(2, $record->occurrences);
        $this->assertCount(1, Mail::sent(OperationalAlertMail::class));

        $this->travel(31)->minutes();

        $alerts->notify('refund.failed', 'Refund failed', $context);

        $this->assertSame(3, OperationalAlertRecord::query()->sole()->occurrences);
        $this->assertCount(2, Mail::sent(OperationalAlertMail::class));
    }

    public function test_the_hourly_cap_of_twenty_emails_still_stores_every_alert(): void
    {
        $alerts = app(OperationalAlert::class);

        for ($i = 1; $i <= 21; $i++) {
            $alerts->notify('webhook.amount_mismatch', 'Mismatch '.$i, ['order_id' => $i]);
        }

        $this->assertSame(21, OperationalAlertRecord::query()->count());
        $this->assertCount(20, Mail::sent(OperationalAlertMail::class));
    }

    public function test_the_context_is_scrubbed_before_it_is_stored_or_emailed(): void
    {
        app(OperationalAlert::class)->notify('test.scrub', 'Scrub me', [
            'order_id' => 9,
            'amount' => 100,
            'secret' => 'super-secret',
            'token' => 'tok_123',
            'api_key' => 'sk_live_123',
            'password' => 'hunter2',
            'authorization' => 'Bearer xyz',
            'email' => 'ana@example.com',
            'phone' => '+52 998 123 4567',
            'card_number' => '4242424242424242',
            'customer' => [
                'email' => 'ana@example.com',
                'phone' => '+52 998 123 4567',
                'note' => 'keep this',
            ],
        ], 'warning');

        $context = OperationalAlertRecord::query()->sole()->context;

        $this->assertSame(9, $context['order_id']);
        $this->assertSame(100, $context['amount']);
        $this->assertSame('[redacted]', $context['secret']);
        $this->assertSame('[redacted]', $context['token']);
        $this->assertSame('[redacted]', $context['api_key']);
        $this->assertSame('[redacted]', $context['password']);
        $this->assertSame('[redacted]', $context['authorization']);
        $this->assertSame('[redacted]', $context['email']);
        $this->assertSame('[redacted]', $context['phone']);
        $this->assertSame('[redacted]', $context['card_number']);
        $this->assertSame('[redacted]', $context['customer']['email']);
        $this->assertSame('[redacted]', $context['customer']['phone']);
        $this->assertSame('keep this', $context['customer']['note']);

        $encoded = json_encode($context, JSON_THROW_ON_ERROR);
        $html = Mail::sent(OperationalAlertMail::class)->first()->render();

        foreach (['super-secret', 'tok_123', 'sk_live_123', 'hunter2', 'Bearer xyz', 'ana@example.com', '4242424242424242'] as $needle) {
            $this->assertStringNotContainsString($needle, $encoded);
            $this->assertStringNotContainsString($needle, $html);
        }

        $this->assertStringContainsString('keep this', $html);
    }

    public function test_a_mailer_failure_never_reaches_the_caller(): void
    {
        Log::spy();
        $this->fakeFailingMailer();

        app(OperationalAlert::class)->notify('email.confirmation_exhausted', 'No email', ['order_id' => 5]);

        $this->assertSame(1, OperationalAlertRecord::query()->count());

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message) => $message === 'Operational alert email could not be sent')
            ->once();
    }

    public function test_a_database_failure_never_reaches_the_caller(): void
    {
        // The FK to the severity catalog is a real write failure, without DDL.
        SeveridadAlerta::query()->where('codigo', 'error')->delete();

        app(OperationalAlert::class)->notify('webhook.handler_failed', 'No row', ['event_id' => 'evt_1'], 'error');

        $this->assertSame(0, OperationalAlertRecord::query()->count());
    }

    public function test_the_email_is_skipped_and_logged_without_an_internal_recipient(): void
    {
        config(['mail.internal_to' => '']);
        SiteSettings::forget();
        Log::spy();

        app(OperationalAlert::class)->notify('scheduler.stale', 'Scheduler stale', ['dedupe_key' => 'scheduler']);

        $this->assertSame(1, OperationalAlertRecord::query()->count());
        Mail::assertNothingSent();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message) => str_contains($message, 'no internal recipient'))
            ->once();
    }
}
