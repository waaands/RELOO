<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\MeetingPoint;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileStageEightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_profile_shows_join_date_and_transaction_summary(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'created_at' => '2026-01-15 10:00:00',
        ]);
        $other = User::factory()->create(['role' => UserRole::User]);

        $this->makeOrder($user, $other, OrderStatus::Completed);
        $this->makeOrder($other, $user, OrderStatus::Completed);
        $this->makeOrder($user, $other, OrderStatus::PendingConfirmation);
        $this->makeOrder($other, $user, OrderStatus::Confirmed);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Tanggal bergabung')
            ->assertSee('15/01/2026')
            ->assertSee('Ringkasan transaksi')
            ->assertViewHas('summary', fn (array $summary): bool => $summary === [
                'completed' => 2,
                'active' => 2,
                'purchases' => 1,
                'sales' => 1,
            ]);
    }

    public function test_email_cannot_be_changed_from_the_profile(): void
    {
        $user = User::factory()->create(['email' => 'asal@mahasiswa.pcr.ac.id']);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Email kampus tidak dapat diubah.')
            ->assertSee('readonly', false)
            ->assertDontSee('name="email"', false);

        $this->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@mahasiswa.pcr.ac.id',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('asal@mahasiswa.pcr.ac.id', $user->email);
    }

    public function test_user_can_change_password_only_with_the_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'password-salah',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('profile.show'))
            ->assertSessionHas('success', 'Password berhasil diperbarui.');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
    }

    public function test_phone_remains_optional_and_password_confirmation_is_required(): void
    {
        $user = User::factory()->create(['phone' => '081234567890']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'phone' => '',
        ])->assertRedirect(route('profile.show'));

        $this->assertNull($user->fresh()->phone);

        $this->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'berbeda-123',
        ])->assertSessionHasErrors('password');
    }

    private function makeOrder(User $buyer, User $seller, OrderStatus $status): Order
    {
        $point = MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(6)),
            'location_detail' => 'Area kampus PCR.',
            'is_active' => true,
        ]);

        return Order::create([
            'order_number' => 'RLO-'.Str::upper(Str::random(10)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'meeting_point_id' => $point->id,
            'meeting_point_name' => $point->name,
            'meeting_point_detail' => $point->location_detail,
            'status' => $status,
            'subtotal' => 10000,
            'total' => 10000,
            'completed_at' => $status === OrderStatus::Completed ? now() : null,
        ]);
    }
}
