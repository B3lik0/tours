<?php

namespace Tests\Feature\Mail;

use App\Mail\InternalNewBookingMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderMailer;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Mail;

class InternalRecipientTest extends MailTestCase
{
    public function test_the_site_setting_beats_the_environment_mailbox(): void
    {
        config(['mail.internal_to' => 'env@example.com']);
        SiteSetting::create(['key' => 'internal_notice_email', 'value' => 'cms@example.com']);

        $this->assertSame('cms@example.com', app(OrderMailer::class)->internalRecipient());
    }

    public function test_an_empty_setting_falls_back_to_the_environment_mailbox(): void
    {
        config(['mail.internal_to' => 'env@example.com']);
        SiteSetting::create(['key' => 'internal_notice_email', 'value' => '']);

        $this->assertSame('env@example.com', app(OrderMailer::class)->internalRecipient());
    }

    public function test_without_a_setting_the_environment_mailbox_is_used(): void
    {
        config(['mail.internal_to' => 'env@example.com']);

        $this->assertSame('env@example.com', app(OrderMailer::class)->internalRecipient());
    }

    public function test_the_booking_mails_keep_the_right_recipients_with_the_setting(): void
    {
        Mail::fake();

        config(['mail.internal_to' => 'env@example.com']);
        SiteSetting::create(['key' => 'internal_notice_email', 'value' => 'cms@example.com']);

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertTrue($mailer->sendConfirmation($order));
        $this->assertTrue($mailer->sendInternalNotice($order));

        $confirmation = Mail::sent(OrderConfirmationMail::class)->first();
        $notice = Mail::sent(InternalNewBookingMail::class)->first();

        $this->assertNotNull($confirmation);
        $this->assertTrue($confirmation->hasTo('ana@example.com'));

        $this->assertNotNull($notice);
        $this->assertTrue($notice->hasTo('cms@example.com'));
        $this->assertFalse($notice->hasTo('env@example.com'));
    }
}
