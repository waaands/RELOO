<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudyProgramAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_user_can_upload_replace_and_remove_profile_photo_without_deleting_other_files(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put('keep.txt', 'keep me');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('profile-one.jpg'),
        ])->assertRedirect(route('profile.show'));

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Profil berhasil diperbarui.')
            ->assertSee('data-auto-dismiss="4000"', false);

        $user->refresh();
        $firstPath = $user->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('home'))->assertOk()->assertSee(Storage::disk('public')->url($firstPath));

        $this->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('profile-two.png'),
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $secondPath = $user->avatar_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'remove_avatar' => '1',
        ])->assertRedirect(route('profile.show'));

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($secondPath);
        Storage::disk('public')->assertExists('keep.txt');
    }

    public function test_profile_rejects_non_image_avatar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->create('avatar.txt', 5, 'text/plain'),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_profile_dropdown_offers_profile_products_orders_and_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('data-bs-toggle="dropdown"', false)
            ->assertSee($user->name)
            ->assertSeeInOrder(['Profil Saya', 'Produk Saya', 'Pesanan Aktif', 'Pesanan Masuk', 'Keluar'])
            ->assertDontSee('Jual barang');
    }

    public function test_user_profile_shows_database_information_photo_and_all_shortcuts(): void
    {
        Storage::disk('public')->put('avatars/student.jpg', 'image contents');
        $user = User::factory()->create([
            'phone' => '081234567890',
            'avatar_path' => 'avatars/student.jpg',
        ]);

        $response = $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($user->phone)
            ->assertSee(Storage::disk('public')->url($user->avatar_path))
            ->assertSee('Edit Profil')
            ->assertDontSee('Simpan perubahan')
            ->assertSee('Belum diisi');

        foreach ([
            'my-products.index', 'cart.index', 'orders.index',
            'seller.orders.index', 'conversations.index', 'my-products.create',
        ] as $routeName) {
            $response->assertSee('href="'.route($routeName).'"', false);
        }
    }

    public function test_profile_and_edit_pages_are_separate_and_profile_is_self_scoped(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->get(route('profile.show'))->assertRedirect(route('login'));

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('href="'.route('profile.edit').'"', false)
            ->assertDontSee('action="'.route('profile.update').'"', false);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('action="'.route('profile.update').'"', false)
            ->assertSee('href="'.route('profile.show').'"', false);

        $this->get('/profile/'.$otherUser->id)->assertNotFound();
    }
}
