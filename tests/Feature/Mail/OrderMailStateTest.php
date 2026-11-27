<?php

namespace Tests\Feature\Mail;

use App\Mail\OrderMailState;
use App\Models\Order;

class OrderMailStateTest extends MailTestCase
{
    public function test_only_one_process_claims_the_confirmation_email(): void
    {
        $order = $this->confirmedOrder('es');

        // The single conditional UPDATE is the real concurrency guard: two
        // sequential claims simulate two processes racing for the same row.
        $this->assertTrue(OrderMailState::claimConfirmation($order));
        $this->assertFalse(OrderMailState::claimConfirmation($order));

        $order->refresh();
        $this->assertSame(1, $order->confirmation_email_attempts);
        $this->assertNotNull($order->confirmation_email_last_attempt_at);
        $this->assertNull($order->confirmation_email_sent_at);
    }

    public function test_the_confirmation_attempts_cap_blocks_new_claims(): void
    {
        $order = $this->confirmedOrder('es');

        Order::query()->whereKey($order->id)->update([
            'confirmation_email_attempts' => OrderMailState::MAX_ATTEMPTS,
            'confirmation_email_last_attempt_at' => now()->subMinutes(10),
        ]);

        $this->assertFalse(OrderMailState::claimConfirmation($order->fresh()));
        $this->assertSame(5, $order->fresh()->confirmation_email_attempts);
    }

    public function test_only_one_process_claims_the_internal_notice_and_the_late_payment_email(): void
    {
        $order = $this->latePaymentOrder('es');
        $order->forceFill(['internal_notice_sent_at' => null])->save();

        $this->assertTrue(OrderMailState::claimInternalNotice($order));
        $this->assertFalse(OrderMailState::claimInternalNotice($order));
        $this->assertNotNull($order->fresh()->internal_notice_sent_at);

        OrderMailState::releaseInternalNotice($order);
        $this->assertNull($order->fresh()->internal_notice_sent_at);

        $this->assertTrue(OrderMailState::claimLatePayment($order));
        $this->assertFalse(OrderMailState::claimLatePayment($order));
        $this->assertNotNull($order->fresh()->late_payment_email_sent_at);

        OrderMailState::releaseLatePayment($order);
        $this->assertNull($order->fresh()->late_payment_email_sent_at);
    }
}
