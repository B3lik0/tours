<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Livewire\Auth\Login as CustomerLogin;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\Admin\TeamException;
use App\Services\Admin\TeamManager;
use Database\Seeders\CatalogSeeder;
use Filament\Auth\Pages\Login as AdminLogin;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->withoutVite();
    }

    public function test_admin_creates_a_team_member_with_a_localized_reset_link(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $token = null;

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callAction('createMember', data: [
                'name' => 'Nuevo Operador',
                'email' => 'nuevo@example.com',
                'role' => 'staff',
                'language' => 'en',
            ])
            ->assertNotified(__('admin.team.created'));

        $member = User::query()->where('email', 'nuevo@example.com')->sole();

        $this->assertSame('Nuevo Operador', $member->name);
        $this->assertSame('staff', $member->rol_id);
        $this->assertSame('en', $member->language);
        $this->assertTrue($member->activo);
        $this->assertNotNull($member->email_verified_at);
        $this->assertFalse(Hash::check('password', $member->password));
        $this->assertFalse(Hash::check('nuevo@example.com', $member->password));

        Notification::assertSentTo(
            $member,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use ($member, &$token): bool {
                $token = $notification->token;

                return str_contains(
                    (string) $notification->toMail($member)->actionUrl,
                    '/en/reset-password/'.$notification->token,
                );
            }
        );

        $this->assertNotNull($token);

        $audit = AuditLog::query()->where('action', 'user.created')->sole();

        $this->assertSame('user', $audit->entity_type);
        $this->assertSame($member->id, $audit->entity_id);
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertStringContainsString('"rol_id":"staff"', (string) $audit->after_snapshot);
        $this->assertStringContainsString('"activo":true', (string) $audit->after_snapshot);

        $this->assertAuditHasNoSecrets($token);
    }

    public function test_a_duplicate_email_is_rejected(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'nuevo@example.com', 'rol_id' => 'customer']);

        $this->actingAs($admin);

        try {
            app(TeamManager::class)->createMember('Otra persona', 'NUEVO@example.com', 'staff', 'es');
            $this->fail('The duplicate email should have been rejected.');
        } catch (TeamException $exception) {
            $this->assertSame(__('admin.team.errors.duplicate_email'), $exception->getMessage());
        }

        $this->assertSame(1, User::query()->where('email', 'nuevo@example.com')->count());
    }

    public function test_only_team_roles_can_be_given_to_a_new_member(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        foreach (['customer', 'owner'] as $role) {
            try {
                app(TeamManager::class)->createMember('No permitido', 'blocked@example.com', $role, 'es');
                $this->fail("The role [{$role}] should have been rejected.");
            } catch (TeamException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(0, User::query()->where('email', 'blocked@example.com')->count());
    }

    public function test_admin_changes_a_role_and_the_sessions_are_invalidated(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $previousToken = $staff->remember_token;

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callTableAction('changeRole', $staff, data: ['role' => 'admin'])
            ->assertNotified(__('admin.team.role_changed'));

        $staff->refresh();

        $this->assertSame('admin', $staff->rol_id);
        $this->assertNotSame($previousToken, $staff->remember_token);

        $audit = AuditLog::query()->where('action', 'user.role.changed')->sole();

        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertSame($staff->id, $audit->entity_id);
        $this->assertStringContainsString('"rol_id":"staff"', (string) $audit->before_snapshot);
        $this->assertStringContainsString('"rol_id":"admin"', (string) $audit->after_snapshot);
    }

    public function test_an_admin_cannot_change_their_own_role(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callTableAction('changeRole', $admin, data: ['role' => 'staff'])
            ->assertNotified(__('admin.team.errors.blocked'));

        $this->assertSame('admin', $admin->fresh()->rol_id);
    }

    public function test_a_customer_is_view_only_and_is_promoted_through_the_dedicated_action(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->filterTable('audience', 'customers')
            ->assertTableActionHidden('changeRole', $customer)
            ->assertTableActionVisible('promote', $customer)
            ->callTableAction('promote', $customer, data: ['role' => 'staff'])
            ->assertNotified(__('admin.team.role_changed'));

        $customer->refresh();

        $this->assertSame('staff', $customer->rol_id);
        $this->assertTrue($customer->activo);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'user.role.changed',
            'entity_type' => 'user',
            'entity_id' => $customer->id,
            'actor_id' => $admin->id,
        ]);
    }

    public function test_a_deactivated_member_can_be_reactivated(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $previousToken = $staff->remember_token;

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callTableAction('deactivate', $staff)
            ->assertNotified(__('admin.team.deactivated'));

        $this->assertFalse($staff->fresh()->activo);
        $this->assertNotSame($previousToken, $staff->fresh()->remember_token);

        $staff->refresh();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callTableAction('reactivate', $staff)
            ->assertNotified(__('admin.team.reactivated'));

        $this->assertTrue($staff->fresh()->activo);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'user.deactivated',
            'entity_id' => $staff->id,
            'actor_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'action' => 'user.reactivated',
            'entity_id' => $staff->id,
            'actor_id' => $admin->id,
        ]);

        $deactivation = AuditLog::query()->where('action', 'user.deactivated')->sole();

        $this->assertStringContainsString('"activo":true', (string) $deactivation->before_snapshot);
        $this->assertStringContainsString('"activo":false', (string) $deactivation->after_snapshot);

        Livewire::test(CustomerLogin::class, ['locale' => 'es'])
            ->set('email', $staff->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($staff);
    }

    public function test_an_admin_cannot_deactivate_themselves(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callTableAction('deactivate', $admin)
            ->assertNotified(__('admin.team.errors.blocked'));

        $this->assertTrue($admin->fresh()->activo);
    }

    public function test_the_last_active_admin_cannot_be_demoted(): void
    {
        $first = $this->admin();
        $second = $this->admin();
        $manager = app(TeamManager::class);

        $this->actingAs($first);
        $manager->changeRole($second, 'staff');

        // The second request was already authenticated as an admin when the
        // first one committed, like two admins demoting each other at once.
        $this->actingAs($second);

        try {
            $manager->changeRole($first, 'staff', $second);
            $this->fail('The last active admin should not be demoted.');
        } catch (TeamException $exception) {
            $this->assertSame(__('admin.team.errors.last_admin'), $exception->getMessage());
        }

        $this->assertSame('admin', $first->fresh()->rol_id);
        $this->assertSame('staff', $second->fresh()->rol_id);
    }

    public function test_the_last_active_admin_cannot_be_deactivated(): void
    {
        $first = $this->admin();
        $second = $this->admin();
        $manager = app(TeamManager::class);

        $this->actingAs($first);
        $manager->deactivate($second);

        $this->actingAs($second);

        try {
            $manager->deactivate($first, $second);
            $this->fail('The last active admin should not be deactivated.');
        } catch (TeamException $exception) {
            $this->assertSame(__('admin.team.errors.last_admin'), $exception->getMessage());
        }

        $this->assertTrue($first->fresh()->activo);
        $this->assertFalse($second->fresh()->activo);
    }

    public function test_the_active_admin_count_is_read_inside_the_transaction_with_locked_rows(): void
    {
        $levels = [];

        DB::listen(function (QueryExecuted $query) use (&$levels): void {
            if (
                str_contains($query->sql, 'from `users`')
                && str_contains(strtolower($query->sql), 'for update')
            ) {
                $levels[] = DB::transactionLevel();
            }
        });

        $admin = $this->admin();
        $staff = $this->staff();

        $this->actingAs($admin);

        app(TeamManager::class)->changeRole($staff, 'admin');

        $this->assertNotEmpty($levels);

        foreach ($levels as $level) {
            $this->assertGreaterThanOrEqual(1, $level);
        }
    }

    public function test_role_and_active_changes_drop_the_stored_sessions(): void
    {
        config(['session.driver' => 'database']);

        $admin = $this->admin();
        $promoted = $this->staff();
        $deactivated = $this->staff();

        foreach ([[$promoted, 'promoted-session'], [$deactivated, 'deactivated-session']] as [$user, $sessionId]) {
            DB::table('sessions')->insert([
                'id' => $sessionId,
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'phpunit',
                'payload' => 'payload',
                'last_activity' => now()->timestamp,
            ]);
        }

        $this->actingAs($admin);

        $manager = app(TeamManager::class);
        $manager->changeRole($promoted, 'admin');
        $manager->deactivate($deactivated);

        $this->assertSame(
            0,
            DB::table('sessions')->whereIn('user_id', [$promoted->id, $deactivated->id])->count(),
        );
    }

    public function test_an_inactive_customer_cannot_sign_in(): void
    {
        $inactive = User::factory()->create([
            'rol_id' => 'customer',
            'activo' => false,
            'password' => 'secret-password',
        ]);

        Livewire::test(CustomerLogin::class, ['locale' => 'es'])
            ->set('email', $inactive->email)
            ->set('password', 'secret-password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_an_inactive_team_member_cannot_sign_in_to_the_panel(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $inactive = User::factory()->create([
            'rol_id' => 'staff',
            'activo' => false,
            'password' => Hash::make('password'),
        ]);

        Livewire::test(AdminLogin::class)
            ->fillForm(['email' => $inactive->email, 'password' => 'password'])
            ->call('authenticate');

        $this->assertGuest();
    }

    public function test_an_open_session_of_a_deactivated_customer_is_rejected_on_the_next_request(): void
    {
        $user = $this->customer();

        $this->actingAs($user);

        $user->forceFill(['activo' => false])->save();

        $this->get(route('account', ['locale' => 'es']))
            ->assertRedirect(route('login', ['locale' => 'es']));

        $this->assertGuest();
    }

    public function test_admin_sends_a_reset_link_with_a_neutral_confirmation(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $customer = $this->customer();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->filterTable('audience', 'customers')
            ->callTableAction('sendResetLink', $customer)
            ->assertNotified(__('admin.team.reset.neutral'));

        Notification::assertSentTo($customer, ResetPasswordNotification::class);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'user.password_reset_link_sent',
            'entity_type' => 'user',
            'entity_id' => $customer->id,
            'actor_id' => $admin->id,
        ]);
    }

    public function test_the_neutral_confirmation_does_not_change_when_the_broker_throttles(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $staff = $this->staff();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callTableAction('sendResetLink', $staff)
            ->assertNotified(__('admin.team.reset.neutral'))
            ->callTableAction('sendResetLink', $staff)
            ->assertNotified(__('admin.team.reset.neutral'));

        Notification::assertSentToTimes($staff, ResetPasswordNotification::class, 1);
    }

    public function test_reset_links_are_throttled_per_target_account(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $staff = $this->staff();

        $this->actingAs($admin);

        $manager = app(TeamManager::class);

        for ($attempt = 0; $attempt < TeamManager::RESET_LINK_LIMIT; $attempt++) {
            $manager->sendPasswordResetLink($staff);
        }

        try {
            $manager->sendPasswordResetLink($staff);
            $this->fail('The fourth reset link in an hour should be throttled.');
        } catch (TeamException) {
            $this->assertTrue(true);
        }

        $this->assertSame(
            TeamManager::RESET_LINK_LIMIT,
            AuditLog::query()->where('action', 'user.password_reset_link_sent')->count(),
        );
    }

    private function assertAuditHasNoSecrets(string $token): void
    {
        foreach (AuditLog::query()->get() as $audit) {
            foreach ([$audit->before_snapshot, $audit->after_snapshot] as $snapshot) {
                if ($snapshot === null) {
                    continue;
                }

                $this->assertStringNotContainsStringIgnoringCase('password', $snapshot);
                $this->assertStringNotContainsString('remember_token', $snapshot);
                $this->assertStringNotContainsString($token, $snapshot);
            }
        }
    }
}
