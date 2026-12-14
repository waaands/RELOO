<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AccountDeletionFileCleanup;
use App\Models\Conversation;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use LogicException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class AccountDeletionFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_model_and_conversation_snapshot_are_persisted(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);

        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_name_snapshot' => 'Laptop Uji',
        ]);
        $cleanup = AccountDeletionFileCleanup::create([
            'user_id' => $seller->id,
            'disk' => 'public',
            'path' => 'products/example.jpg',
            'queued_at' => Carbon::now(),
        ]);

        $this->assertSame('Laptop Uji', $conversation->fresh()->product_name_snapshot);
        $this->assertSame('pending', $cleanup->fresh()->status);
        $this->assertDatabaseHas('account_deletion_file_cleanups', ['id' => $cleanup->id, 'user_id' => $seller->id]);
    }

    public function test_service_rejects_primary_admin(): void
    {
        $service = app(AccountDeletionService::class);
        $admin = User::factory()->create(['id' => 2, 'role' => UserRole::Admin, 'is_active' => true]);
        $primaryAdmin = User::factory()->create(['id' => 1, 'role' => UserRole::Admin, 'is_active' => true]);
        $this->expectExceptionObject(new AccessDeniedHttpException('Admin utama tidak dapat dihapus.'));
        $service->assertTargetReady($admin, $primaryAdmin);
    }

    public function test_service_rejects_admin_target(): void
    {
        $service = app(AccountDeletionService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $this->expectException(NotFoundHttpException::class);
        $service->assertTargetReady($admin, $otherAdmin);
    }

    public function test_service_rejects_anonymized_account(): void
    {
        $service = app(AccountDeletionService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $anonymized = User::factory()->create(['role' => UserRole::User, 'is_active' => false, 'anonymized_at' => now()]);

        $this->expectException(LogicException::class);
        $service->assertTargetReady($admin, $anonymized);
    }

    public function test_service_allows_a_non_active_user_that_is_not_anonymized(): void
    {
        $service = app(AccountDeletionService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $inactive = User::factory()->create(['role' => UserRole::User, 'is_active' => false, 'anonymized_at' => null]);

        $service->assertTargetReady($admin, $inactive);
        $this->assertTrue(true);
    }
}
