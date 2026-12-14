<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_success_flash_is_rendered_once_with_close_and_four_second_timeout(): void
    {
        $user = User::factory()->create();
        $message = 'Profil berhasil diperbarui.';

        $response = $this->actingAs($user)
            ->withSession(['success' => $message])
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee($message)
            ->assertSee('data-auto-dismiss="4000"', false)
            ->assertSee('data-bs-dismiss="alert"', false)
            ->assertSee('alert-success', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-flash-alert'));
    }

    public function test_error_warning_and_info_flash_use_their_semantic_alert_styles(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession([
                'error' => 'Tindakan gagal.',
                'warning' => 'Periksa informasi ini.',
                'info' => 'Informasi RELOO.',
            ])
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Tindakan gagal.')
            ->assertSee('Periksa informasi ini.')
            ->assertSee('Informasi RELOO.')
            ->assertSee('alert-danger', false)
            ->assertSee('alert-warning', false)
            ->assertSee('alert-info', false);

        $this->assertSame(3, substr_count($response->getContent(), 'data-flash-alert'));
    }

    public function test_validation_errors_remain_visible_without_temporary_flash_marker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => str_repeat('1', 31),
            ])
            ->assertOk()
            ->assertSee('alert-danger', false)
            ->assertSee('is-invalid', false)
            ->assertDontSee('data-flash-alert', false);
    }

    public function test_admin_layout_uses_the_same_single_flash_component(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $message = 'Kategori berhasil diperbarui.';

        $response = $this->actingAs($admin)
            ->withSession(['success' => $message])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($message)
            ->assertSee('data-auto-dismiss="4000"', false)
            ->assertSee('data-bs-dismiss="alert"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-flash-alert'));
    }
}
