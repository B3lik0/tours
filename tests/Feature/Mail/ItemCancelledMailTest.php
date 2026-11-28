<?php

namespace Tests\Feature\Mail;

use App\Mail\InternalItemCancelledMail;
use App\Mail\ItemCancelledMail;
use App\Mail\OrderMailState;
use App\Mail\OrderMailer;
use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Currency;
use App\Services\Orders\CancellationService;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\Feature\Admin\Concerns\BuildsBookings;

class ItemCancelledMailTest extends MailTestCase
{
    use BuildsBookings;

    public function test_a_customer_cancellation_emails_the_traveler_and_the_team_once(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'ana@example.com', 'name' => 'Ana Traveler']);
        [$order, $item] = $this->booking($owner, 'es');

        app(CancellationService::class)->cancelWithPolicy(
            $item,
            false,
            null,
            'customer_requested',
            'customer-cancel-token',
            customerSelfService: true,
        );

        $traveler = Mail::sent(ItemCancelledMail::class);

        $this->assertCount(1, $traveler);

        /** @var ItemCancelledMail $mail */
        $mail = $traveler->first();
        $this->assertTrue($mail->hasTo('ana@example.com'));
        $this->assertSame('es', $mail->locale);
        $this->assertSame('Tu reserva fue cancelada: '.$order->booking_code, $mail->subjectLine);

        $html = $mail->render();
        $this->assertStringContainsString('Ana Traveler', $html);
        $this->assertStringContainsString($order->booking_code, $html);
        $this->assertStringContainsString('Isla Mujeres en catamarán', $html);
        $this->assertStringContainsString('3,500.00 MXN', $html);
        $this->assertStringContainsString('5 a 10 días hábiles', $html);
        $this->assertStringContainsString('tarjeta original', $html);
        $this->assertStringNotContainsString('2,000.00', $html);
        $this->assertStringNotContainsString('Stripe', $html);
        $this->assertStringNotContainsString('reembolsamos 350000', $html);

        $internal = Mail::sent(InternalItemCancelledMail::class);

        $this->assertCount(1, $internal);
        $this->assertTrue($internal->first()->hasTo('team@example.com'));

        $internalHtml = $internal->first()->render();
        $this->assertStringContainsString('El cliente (autoservicio)', $internalHtml);
        $this->assertStringContainsString('Completado', $internalHtml);
        $this->assertStringContainsString('ana@example.com', $internalHtml);
        $this->assertStringContainsString('Ana Traveler', $internalHtml);

        $item->refresh();
        $this->assertNotNull($item->cancellation_email_sent_at);
        $this->assertSame(1, $item->cancellation_email_attempts);
        $this->assertNotNull($item->cancellation_internal_notice_sent_at);
    }

    public function test_an_admin_cancellation_notifies_the_traveler_in_the_order_locale(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'ana@example.com', 'name' => 'Ana Traveler']);
        $admin = User::factory()->create(['rol_id' => 'admin', 'activo' => true]);

        [$order, $item] = $this->booking($owner, 'en');

        $this->actingAs($admin);

        app(CancellationService::class)->cancel($item, false, null, 'Admin cancellation', 'admin-cancel-token');

        $sent = Mail::sent(ItemCancelledMail::class);

        $this->assertCount(1, $sent);
        $this->assertSame('en', $sent->first()->locale);
        $this->assertSame('Your booking was cancelled: '.$order->booking_code, $sent->first()->subjectLine);
        $this->assertStringContainsString('5 to 10 business days', $sent->first()->render());

        $internal = Mail::sent(InternalItemCancelledMail::class);
        $this->assertCount(1, $internal);
        $this->assertStringContainsString('The team (admin panel)', $internal->first()->render());

        $this->assertFalse(app(OrderMailer::class)->sendItemCancelled($item->fresh(), false));
        $this->assertCount(1, Mail::sent(ItemCancelledMail::class));
    }

    public function test_a_cancellation_without_a_refund_says_there_is_no_refund(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'ana@example.com']);
        $admin = User::factory()->create(['rol_id' => 'admin', 'activo' => true]);

        [$order, $item] = $this->booking($owner, 'es', [
            'departure' => $this->departureStartingAt(now()->addHours(2)),
        ]);

        $this->actingAs($admin);
        app(CancellationService::class)->cancel($item, false, 0, 'Late cancellation', 'zero-refund-token');

        $html = Mail::sent(ItemCancelledMail::class)->first()->render();

        $this->assertStringContainsString(__('mail.item_cancelled.no_refund', [], 'es'), $html);
        $this->assertStringNotContainsString(__('mail.item_cancelled.refund_processing', [], 'es'), $html);

        $this->assertStringContainsString(
            __('mail.internal_item_cancelled.refund_status.none', [], 'es'),
            Mail::sent(InternalItemCancelledMail::class)->first()->render(),
        );
    }

    public function test_the_retry_command_respects_the_backoff_and_resends_after_two_minutes(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'ana@example.com']);
        [$order, $item] = $this->booking($owner, 'es');

        app(CancellationService::class)->cancelWithPolicy(
            $item,
            false,
            null,
            'customer_requested',
            'retry-cancel-token',
            customerSelfService: true,
        );

        // Simulate the listener having claimed both sends and failed: the
        // customer email keeps its attempt, the internal claim was released.
        OrderItem::query()->whereKey($item->id)->update([
            'cancellation_email_sent_at' => null,
            'cancellation_email_attempts' => 1,
            'cancellation_email_last_attempt_at' => now(),
            'cancellation_internal_notice_sent_at' => null,
            'updated_at' => now(),
        ]);

        Mail::fake();

        $this->artisan('orders:send-emails')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertSame(1, $item->fresh()->cancellation_email_attempts);

        $this->travel(2)->minutes();

        $this->artisan('orders:send-emails')->assertSuccessful();

        $this->assertCount(1, Mail::sent(ItemCancelledMail::class));
        $this->assertCount(1, Mail::sent(InternalItemCancelledMail::class));

        $item->refresh();
        $this->assertNotNull($item->cancellation_email_sent_at);
        $this->assertSame(2, $item->cancellation_email_attempts);
        $this->assertNotNull($item->cancellation_internal_notice_sent_at);
    }

    public function test_the_retry_command_stops_after_five_attempts_and_logs_the_item(): void
    {
        Mail::fake();
        Log::spy();

        $owner = User::factory()->create();
        [$order, $item] = $this->booking($owner, 'es');

        Order::query()->whereKey($order->id)->update(['estado_codigo' => 'cancelada']);
        OrderItem::query()->whereKey($item->id)->update([
            'estado_codigo' => 'cancelado',
            'cancellation_email_sent_at' => null,
            'cancellation_email_attempts' => 5,
            'cancellation_email_last_attempt_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ]);

        $this->artisan('orders:send-emails')->assertSuccessful();

        Mail::assertNotSent(ItemCancelledMail::class);

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => $message === 'Giving up on the item cancellation email'
                && ($context['order_item_id'] ?? null) === $item->id)
            ->once();
    }

    public function test_the_retry_command_stops_after_twenty_four_hours_and_logs_the_item(): void
    {
        Mail::fake();
        Log::spy();

        $owner = User::factory()->create();
        [$order, $item] = $this->booking($owner, 'es');

        Order::query()->whereKey($order->id)->update(['estado_codigo' => 'cancelada']);
        OrderItem::query()->whereKey($item->id)->update([
            'estado_codigo' => 'cancelado',
            'cancellation_email_sent_at' => null,
            'cancellation_email_attempts' => 0,
            'cancellation_email_last_attempt_at' => null,
            'updated_at' => now()->subHours(25),
        ]);

        $this->artisan('orders:send-emails')->assertSuccessful();

        Mail::assertNotSent(ItemCancelledMail::class);

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => $message === 'Giving up on the item cancellation email'
                && ($context['order_item_id'] ?? null) === $item->id)
            ->once();
    }

    public function test_two_claims_send_exactly_one_email(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'ana@example.com']);
        [$order, $item] = $this->booking($owner, 'es');

        app(CancellationService::class)->cancelWithPolicy(
            $item,
            false,
            null,
            'customer_requested',
            'race-token',
            customerSelfService: true,
        );

        $mailer = app(OrderMailer::class);

        $this->assertFalse($mailer->sendItemCancelled($item->fresh(), true));
        $this->assertFalse(OrderMailState::claimItemCancellation($item->fresh()));
        $this->assertCount(1, Mail::sent(ItemCancelledMail::class));
    }

    public function test_the_internal_notice_is_skipped_and_logged_when_the_mailbox_is_not_configured(): void
    {
        Mail::fake();
        Log::spy();
        config(['mail.internal_to' => '']);

        $owner = User::factory()->create(['email' => 'ana@example.com']);
        [$order, $item] = $this->booking($owner, 'es');

        app(CancellationService::class)->cancelWithPolicy(
            $item,
            false,
            null,
            'customer_requested',
            'no-internal-token',
            customerSelfService: true,
        );

        $this->assertCount(1, Mail::sent(ItemCancelledMail::class));
        Mail::assertNotSent(InternalItemCancelledMail::class);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message) => str_contains($message, 'MAIL_INTERNAL_TO'))
            ->once();
    }

    public function test_a_failed_traveler_email_does_not_block_the_internal_notice(): void
    {
        $this->fakeMailerFailingOn(ItemCancelledMail::class);

        $owner = User::factory()->create(['email' => 'ana@example.com']);
        [$order, $item] = $this->booking($owner, 'es');

        app(CancellationService::class)->cancelWithPolicy(
            $item,
            false,
            null,
            'customer_requested',
            'partial-failure-token',
            customerSelfService: true,
        );

        $item->refresh();

        $this->assertNull($item->cancellation_email_sent_at);
        $this->assertSame(1, $item->cancellation_email_attempts);
        $this->assertNotNull($item->cancellation_internal_notice_sent_at);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{0: Order, 1: OrderItem}
     */
    private function booking(User $owner, string $locale = 'es', array $options = []): array
    {
        $tour = $this->tour();
        $departure = $options['departure'] ?? $this->bookingDeparture($tour);

        $order = $this->makeBookingOrder([
            'user_id' => $owner->id,
            'contact_name' => $owner->name,
            'contact_email' => $owner->email,
            'locale' => $locale,
        ]);

        $item = $this->addBookingItem(
            $order,
            $departure,
            $this->bookingCategory($tour),
            2,
            'confirmado',
            100000,
            175000,
            500,
        );

        $this->addBookingPayment($order);

        Order::query()->whereKey($order->id)->update([
            'confirmation_email_sent_at' => now(),
            'internal_notice_sent_at' => now(),
            'late_payment_email_sent_at' => now(),
        ]);

        return [$order->refresh(), $item->refresh()];
    }

    private function departureStartingAt(\DateTimeInterface $startsAt): Departure
    {
        return Departure::query()->create([
            'tour_id' => $this->tour()->id,
            'starts_at' => $startsAt,
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);
    }

    private function fakeMailerFailingOn(string $mailableClass): void
    {
        $manager = Mockery::mock(MailManager::class);
        $manager->shouldReceive('to')->andReturnSelf();
        $manager->shouldReceive('bcc')->andReturnSelf();
        $manager->shouldReceive('send')->andReturnUsing(function ($mailable) use ($mailableClass) {
            if ($mailable instanceof $mailableClass) {
                throw new RuntimeException('SMTP is down');
            }
        });

        $this->app->instance('mail.manager', $manager);
        Facade::clearResolvedInstance('mail.manager');
    }
}
