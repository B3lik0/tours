<?php

namespace Tests\Feature\Checkout;

use App\Models\CapacityHold;
use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Checkout\Concerns\BuildsCheckout;
use Tests\TestCase;

/**
 * Proves the departure row is really locked before availability is read.
 *
 * The test cannot use RefreshDatabase: it wraps the whole test in a
 * transaction, so a second connection would never see the seeded rows. Instead
 * DatabaseMigrations leaves the data committed. A second MySQL connection takes
 * an exclusive lock on the departure row, then the checkout transaction tries
 * the same SELECT ... FOR UPDATE with a 1 second innodb_lock_wait_timeout; the
 * timeout (error 1205) is only possible if checkout waited for that lock.
 */
class CheckoutLockingTest extends TestCase
{
    use BuildsCheckout;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootCheckoutEnvironment();
    }

    protected function tearDown(): void
    {
        DB::purge('mysql_lock_check');

        // This test commits data (truncation strategy). Force the next
        // RefreshDatabase test to migrate fresh so no state leaks.
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_the_departure_row_lock_serializes_concurrent_checkouts(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        config([
            'database.connections.locker' => array_merge(
                config('database.connections.mysql'),
                ['database' => config('database.connections.mysql.database')]
            ),
        ]);
        DB::purge('locker');

        $locker = DB::connection('locker');
        $locker->statement('SET SESSION innodb_lock_wait_timeout = 1');
        DB::connection()->statement('SET SESSION innodb_lock_wait_timeout = 1');

        $locker->beginTransaction();

        try {
            $locker->table('departure')
                ->where('id', $departure->id)
                ->lockForUpdate()
                ->first();

            try {
                $this->startCheckout();
                $this->fail('Checkout should have waited for the departure row lock.');
            } catch (QueryException $exception) {
                $this->assertSame(1205, (int) ($exception->errorInfo[1] ?? 0));
            }
        } finally {
            $locker->rollBack();
            DB::purge('locker');
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, CapacityHold::query()->count());

        // Once the competing lock is gone the very same checkout succeeds.
        $start = $this->startCheckout();

        $this->assertSame('pendiente', $start->order->fresh()->estado_codigo);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, CapacityHold::query()->count());
    }
}
