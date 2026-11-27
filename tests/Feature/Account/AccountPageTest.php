<?php

namespace Tests\Feature\Account;

use App\Livewire\Account\Index;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_a_verified_user_can_see_the_account_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Ana López',
            'email' => 'ana@example.com',
            'language' => 'es',
        ]);

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSee('Ana López')
            ->assertSee('ana@example.com')
            ->assertSee(__('account.bookings_title', [], 'es'))
            ->assertSee(__('account.bookings_empty', [], 'es'));
    }

    public function test_the_account_page_requires_authentication(): void
    {
        $this->get(route('account', ['locale' => 'es']))
            ->assertRedirect(route('login', ['locale' => 'es']));
    }

    public function test_the_profile_can_be_updated_without_changing_the_email_or_role(): void
    {
        $user = User::factory()->create([
            'name' => 'Ana López',
            'email' => 'ana@example.com',
            'language' => 'es',
            'rol_id' => 'customer',
        ]);

        $this->actingAs($user);

        $component = Livewire::test(Index::class, ['locale' => 'es']);

        $properties = array_keys($component->instance()->all());
        $this->assertNotContains('email', $properties);
        $this->assertNotContains('rol_id', $properties);
        $this->assertNotContains('activo', $properties);

        $component
            ->set('name', 'Ana Actualizada')
            ->set('language', 'en')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('Ana Actualizada', $user->name);
        $this->assertSame('en', $user->language);
        $this->assertSame('ana@example.com', $user->email);
        $this->assertSame('customer', $user->rol_id);
        $this->assertTrue($user->activo);
    }

    public function test_the_profile_update_validates_the_language(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->set('language', 'fr')
            ->call('updateProfile')
            ->assertHasErrors(['language' => 'in']);

        $this->assertSame('es', $user->fresh()->language);
    }

    public function test_the_password_can_be_changed_with_the_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->set('current_password', 'current-password')
            ->set('password', 'brand-new-password')
            ->set('password_confirmation', 'brand-new-password')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_the_current_password_is_required_to_change_it(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->set('current_password', 'wrong-password')
            ->set('password', 'brand-new-password')
            ->set('password_confirmation', 'brand-new-password')
            ->call('updatePassword')
            ->assertHasErrors(['current_password' => 'current_password']);

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_the_new_password_must_have_at_least_ten_characters(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->set('current_password', 'current-password')
            ->set('password', 'ninechars')
            ->set('password_confirmation', 'ninechars')
            ->call('updatePassword')
            ->assertHasErrors(['password']);
    }

    public function test_users_table_has_a_nullable_phone_column(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'phone'));

        $column = collect(Schema::getColumns('users'))->firstWhere('name', 'phone');

        $this->assertNotNull($column);
        $this->assertTrue((bool) $column['nullable']);

        $user = User::factory()->create();

        $this->assertNull($user->phone);
    }

    public function test_the_profile_saves_a_normalized_phone(): void
    {
        $user = User::factory()->create(['phone' => null]);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->set('phone', '+52 (998) 123-4567')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('+529981234567', $user->fresh()->phone);
    }

    public function test_the_profile_clears_the_phone_when_left_empty(): void
    {
        $user = User::factory()->create(['phone' => '+529981234567']);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->set('phone', '')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertNull($user->fresh()->phone);
    }

    public function test_the_profile_rejects_an_invalid_phone(): void
    {
        $user = User::factory()->create(['phone' => null]);
        $this->actingAs($user);

        foreach (['letters', '12345', '123456789012345678901'] as $invalid) {
            Livewire::test(Index::class, ['locale' => 'es'])
                ->set('phone', $invalid)
                ->call('updateProfile')
                ->assertHasErrors(['phone']);
        }

        $this->assertNull($user->fresh()->phone);
    }

    public function test_the_account_page_renders_the_two_column_layout_and_the_password_modal(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSee('md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]', false)
            ->assertSee(__('account.verified_badge', [], 'es'))
            ->assertSee(__('account.security_title', [], 'es'))
            ->assertSee(__('account.change_password', [], 'es'))
            ->assertSee(__('account.bookings_title', [], 'es'))
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-labelledby="password-dialog-title"', false);
    }

    public function test_a_successful_password_change_closes_the_modal(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->call('openPasswordModal')
            ->assertSet('showPasswordModal', true)
            ->set('current_password', 'current-password')
            ->set('password', 'brand-new-password')
            ->set('password_confirmation', 'brand-new-password')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('showPasswordModal', false)
            ->assertSet('status', __('account.password_updated', [], 'es'));

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_a_wrong_current_password_keeps_the_modal_open(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $this->actingAs($user);

        Livewire::test(Index::class, ['locale' => 'es'])
            ->call('openPasswordModal')
            ->set('current_password', 'wrong-password')
            ->set('password', 'brand-new-password')
            ->set('password_confirmation', 'brand-new-password')
            ->call('updatePassword')
            ->assertHasErrors(['current_password' => 'current_password'])
            ->assertSet('showPasswordModal', true);

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }
}
