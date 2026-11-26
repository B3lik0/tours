<?php

namespace Tests\Feature\Account;

use App\Livewire\Account\Index;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
}
