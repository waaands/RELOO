<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_student_can_register_with_a_pcr_email_and_is_assigned_user_role(): void
    {
        Notification::fake();
        $response = $this->post(route('register.store'), [
            'name' => 'Mahasiswa PCR',
            'email' => 'student@mahasiswa.pcr.ac.id',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'student@mahasiswa.pcr.ac.id', 'role' => 'user']);

        $user = User::where('email', 'student@mahasiswa.pcr.ac.id')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertNotSame('StrongPass123', $user->password);
    }

    public function test_unverified_user_must_verify_before_selling_or_transacting(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('my-products.create'))->assertRedirect(route('verification.notice'));
        $this->get(route('cart.index'))->assertRedirect(route('verification.notice'));

        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->get($verifyUrl)->assertRedirect(route('cart.index'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('my-products.create'))->assertOk();
    }

    public function test_registration_rejects_email_outside_the_pcr_student_domain(): void
    {
        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Mahasiswa PCR',
            'email' => 'student@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertRedirect(route('register'))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Mahasiswa PCR',
            'email' => 'student@mahasiswa.pcr.ac.id',
            'password' => 'StrongPass123',
            'password_confirmation' => 'DifferentPass123',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_logs_in_to_marketplace_and_can_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'student@mahasiswa.pcr.ac.id',
            'password' => Hash::make('StrongPass123'),
        ]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'StrongPass123'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_returns_user_to_the_protected_page_they_requested(): void
    {
        $user = User::factory()->create([
            'email' => 'student@mahasiswa.pcr.ac.id',
            'password' => Hash::make('StrongPass123'),
        ]);

        $this->get(route('my-products.create'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'StrongPass123'])
            ->assertRedirect(route('my-products.create'));
    }

    public function test_user_navigation_keeps_marketplace_destinations_without_a_user_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Dashboard Saya')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('conversations.index').'"', false)
            ->assertSee('href="'.route('cart.index').'"', false)
            ->assertSee('href="'.route('profile.show').'"', false)
            ->assertSee('Keluar')
            ->assertSee('href="'.route('seller.orders.index').'"', false)
            ->assertSeeInOrder(['Profil Saya', 'Produk Saya', 'Pesanan Aktif', 'Pesanan Masuk', 'Keluar'])
            ->assertDontSee('Jual barang')
            ->assertDontSee('Daftar');
    }

    public function test_admin_logs_in_to_the_admin_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@pcr.ac.id',
            'role' => UserRole::Admin,
            'password' => Hash::make('StrongPass123'),
        ]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'StrongPass123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@mahasiswa.pcr.ac.id',
            'password' => Hash::make('StrongPass123'),
            'is_active' => false,
        ]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'StrongPass123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_update_own_profile_but_cannot_change_role(): void
    {
        $user = User::factory()->create(['email' => 'student@mahasiswa.pcr.ac.id']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'phone' => '08123456789',
            'bio' => 'Mahasiswa PCR',
            'role' => 'admin',
        ])->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'role' => 'user',
            'phone' => '08123456789',
        ]);
    }

    public function test_admin_route_requires_an_admin_account(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_primary_admin_seeder_does_not_create_a_duplicate_account(): void
    {
        $admin = User::factory()->create([
            'id' => 1,
            'name' => 'Admin Utama',
            'email' => 'admin@pcr.ac.id',
            'role' => UserRole::Admin,
        ]);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'email' => 'admin@pcr.ac.id', 'role' => 'admin']);
    }
}
