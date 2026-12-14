<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Feedback;
use App\Models\Product;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductReportStageNineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    public function test_product_report_notifies_reporter_on_follow_up_and_survives_product_and_account_deletion(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);

        $this->actingAs($reporter)->post(route('feedback.store'), [
            'type' => FeedbackType::ProductReport->value,
            'product_id' => $product->id,
            'category' => 'Penipuan / indikasi penipuan',
            'title' => 'Produk terindikasi penipuan',
            'description' => 'Produk ini meminta pembayaran di luar aturan marketplace.',
        ])->assertRedirect(route('feedback.index'));

        $feedback = Feedback::firstOrFail();
        $this->assertSame(FeedbackType::ProductReport, $feedback->type);

        $this->actingAs($admin)->post(route('admin.products.moderate', $product), [
            'status' => ProductStatus::Hidden->value,
            'reason' => 'Laporan terbukti dan produk disembunyikan dari katalog.',
        ])->assertRedirect();

        Notification::assertSentTo($reporter, MarketplaceActivityNotification::class, function (MarketplaceActivityNotification $notification) use ($reporter): bool {
            $payload = $notification->toDatabase($reporter);

            return $payload['activity'] === 'feedback.product_action'
                && $payload['url'] === route('feedback.show', Feedback::firstOrFail());
        });
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'product.hidden',
            'target_id' => $product->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product), [
            'confirmation' => $product->title,
            'reason' => 'Produk dihapus permanen setelah laporan diverifikasi.',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertNull(Product::withTrashed()->find($product->id));
        $this->assertDatabaseHas('feedbacks', [
            'id' => $feedback->id,
            'product_id' => null,
            'title' => 'Produk terindikasi penipuan',
        ]);

        $this->actingAs($admin)->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Produk terindikasi penipuan')
            ->assertSee($reporter->name);

        app(AccountDeletionService::class)->delete($admin, $reporter);
        $this->assertDatabaseHas('feedbacks', ['id' => $feedback->id]);

        $this->actingAs($admin)->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Akun Tidak Ditemukan');
    }

    public function test_handled_report_is_not_removed_automatically(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $feedback = Feedback::create([
            'user_id' => $reporter->id,
            'type' => FeedbackType::Bug,
            'title' => 'Bug yang sudah ditangani',
            'description' => 'Deskripsi bug yang sudah ditangani admin.',
            'status' => FeedbackStatus::Pending,
        ]);

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Bug sudah diperbaiki pada pembaruan terbaru.',
        ])->assertRedirect();

        $this->assertDatabaseHas('feedbacks', [
            'id' => $feedback->id,
            'status' => FeedbackStatus::Resolved->value,
        ]);
        $this->actingAs($reporter)->get(route('feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Bug sudah diperbaiki pada pembaruan terbaru.');
    }

    private function makeProduct(User $seller): Product
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::create([
            'name' => 'Kategori '.$suffix,
            'slug' => 'kategori-'.$suffix,
            'is_active' => true,
        ]);

        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk '.$suffix,
            'slug' => 'produk-'.$suffix,
            'description' => 'Deskripsi produk pengujian laporan produk.',
            'price' => 10000,
            'condition' => ProductCondition::AsIs,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);
    }
}
