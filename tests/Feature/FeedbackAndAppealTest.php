<?php

namespace Tests\Feature;

use App\Enums\AppealStatus;
use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Feedback;
use App\Models\ModerationAppeal;
use App\Models\Product;
use App\Models\ProductModerationEvent;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeedbackAndAppealTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Notification::fake();
    }

    public function test_user_can_submit_suggestion_criticism_and_bug(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        foreach ([FeedbackType::Suggestion, FeedbackType::Criticism, FeedbackType::Bug] as $type) {
            $response = $this->actingAs($user)->post(route('feedback.store'), [
                'type' => $type->value,
                'title' => 'Judul '.$type->value,
                'description' => 'Deskripsi lengkap untuk '.$type->value,
                'attachment' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ]);

            $response->assertRedirect(route('feedback.index'));
            $feedback = Feedback::query()->where('type', $type->value)->first();
            $this->assertNotNull($feedback);
            $this->assertSame($user->id, $feedback->user_id);
            $this->assertSame(FeedbackStatus::Pending, $feedback->status);
            $this->assertDatabaseCount('feedback_attachments', Feedback::count());
        }
    }

    public function test_user_can_submit_product_report_and_identity_cannot_be_spoofed(): void
    {
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);

        $this->actingAs($reporter)->post(route('feedback.store'), [
            'type' => FeedbackType::ProductReport->value,
            'product_id' => $product->id,
            'category' => 'Penipuan / indikasi penipuan',
            'title' => 'Produk mencurigakan',
            'description' => 'Deskripsi laporan produk yang cukup panjang.',
            'user_id' => 9999,
        ])->assertRedirect(route('feedback.index'));

        $feedback = Feedback::firstOrFail();
        $this->assertSame($reporter->id, $feedback->user_id);
        $this->assertSame($product->id, $feedback->product_id);
        $this->assertSame('Penipuan / indikasi penipuan', $feedback->category);
    }

    public function test_attachment_validation_rejects_invalid_type_and_large_file(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post(route('feedback.store'), [
            'type' => FeedbackType::Bug->value,
            'title' => 'Bug',
            'description' => 'Deskripsi bug yang valid.',
            'attachment' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('attachment');

        $this->actingAs($user)->post(route('feedback.store'), [
            'type' => FeedbackType::Bug->value,
            'title' => 'Bug',
            'description' => 'Deskripsi bug yang valid.',
            'attachment' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('attachment');

        $this->assertDatabaseCount('feedbacks', 0);
    }

    public function test_user_can_only_see_own_feedback(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $other = User::factory()->create(['role' => UserRole::User]);
        $own = Feedback::create(['user_id' => $user->id, 'type' => FeedbackType::Suggestion, 'title' => 'Milik saya', 'description' => 'Deskripsi saya', 'status' => FeedbackStatus::Pending]);
        $foreign = Feedback::create(['user_id' => $other->id, 'type' => FeedbackType::Suggestion, 'title' => 'Milik orang lain', 'description' => 'Deskripsi orang lain', 'status' => FeedbackStatus::Pending]);

        $this->actingAs($user)->get(route('feedback.index'))->assertOk()->assertSee('Milik saya')->assertDontSee('Milik orang lain');
        $this->get(route('feedback.show', $own))->assertOk();
        $this->get(route('feedback.show', $foreign))->assertForbidden();
    }

    public function test_admin_can_view_and_handle_feedback_and_user_gets_notification(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create(['role' => UserRole::User]);
        $feedback = Feedback::create(['user_id' => $user->id, 'type' => FeedbackType::Bug, 'title' => 'Ada bug', 'description' => 'Deskripsi bug aplikasi', 'status' => FeedbackStatus::Pending]);

        $this->actingAs($admin)->get(route('admin.feedback.index'))->assertOk()->assertSee('Ada bug');
        $this->get(route('admin.feedback.show', $feedback))->assertOk()->assertSee('Deskripsi bug aplikasi');

        $this->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Bug sudah kami perbaiki.',
        ])->assertRedirect();

        $feedback->refresh();
        $this->assertSame(FeedbackStatus::Resolved, $feedback->status);
        $this->assertSame($admin->id, $feedback->handled_by);
        $this->assertSame('Bug sudah kami perbaiki.', $feedback->admin_response);
        $this->assertDatabaseHas('feedback_handling_logs', ['feedback_id' => $feedback->id, 'to_status' => FeedbackStatus::Resolved->value]);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'feedback.handled', 'target_id' => $feedback->id]);
        Notification::assertSentTo($user, MarketplaceActivityNotification::class);
    }

    public function test_user_cannot_change_status_and_guest_user_cannot_access_admin_feedback_routes(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $feedback = Feedback::create(['user_id' => $user->id, 'type' => FeedbackType::Suggestion, 'title' => 'Saran', 'description' => 'Deskripsi saran', 'status' => FeedbackStatus::Pending]);

        $this->get(route('admin.feedback.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.feedback.index'))->assertForbidden();
        $this->patch(route('admin.feedback.update', $feedback), ['status' => FeedbackStatus::Resolved->value, 'admin_response' => 'coba'])->assertForbidden();
        $this->assertSame(FeedbackStatus::Pending, $feedback->fresh()->status);
    }

    public function test_product_moderation_records_events_and_notifies_seller(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);

        $this->actingAs($admin)->post(route('admin.products.moderate', $product), [
            'status' => ProductStatus::Hidden->value,
            'reason' => 'Produk disembunyikan karena laporan valid.',
        ])->assertRedirect();

        $this->assertDatabaseHas('product_moderation_events', ['product_id' => $product->id, 'action' => 'hidden']);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'product.hidden', 'target_id' => $product->id]);
        Notification::assertSentTo($seller, MarketplaceActivityNotification::class);
    }

    public function test_only_owner_can_submit_appeal_second_appeal_rejected_and_decision_recorded(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $other = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);

        $this->actingAs($admin)->post(route('admin.products.moderate', $product), [
            'status' => ProductStatus::Hidden->value,
            'reason' => 'Produk disembunyikan karena laporan valid.',
        ])->assertRedirect();

        $event = ProductModerationEvent::query()
            ->where('product_id', $product->id)
            ->oldest('id')
            ->firstOrFail();

        $this->actingAs($other)->get(route('appeals.create', $product))->assertForbidden();
        $this->actingAs($other)->post(route('appeals.store', $product), [
            'product_moderation_event_id' => $event->id,
            'reason' => 'Saya mencoba mengajukan banding produk milik orang lain.',
        ])->assertForbidden();

        $this->actingAs($seller)->get(route('appeals.create', $product))
            ->assertOk()
            ->assertSee('Ajukan banding');

        $this->actingAs($seller)->post(route('appeals.store', $product), [
            'product_moderation_event_id' => $event->id,
            'reason' => 'Produk saya tidak melanggar aturan marketplace.',
            'evidence' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('my-products.index'));

        $appeal = ModerationAppeal::query()->firstOrFail();
        $this->assertSame($seller->id, $appeal->user_id);
        $this->assertSame($product->id, $appeal->product_id);
        $this->assertSame($event->id, $appeal->product_moderation_event_id);
        $this->assertSame(AppealStatus::Pending, $appeal->status);
        $this->assertDatabaseCount('moderation_appeals', 1);

        $this->actingAs($seller)->post(route('appeals.store', $product), [
            'product_moderation_event_id' => $event->id,
            'reason' => 'Percobaan banding kedua untuk keputusan yang sama.',
        ])->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('moderation_appeals', 1);

        $this->actingAs($admin)->get(route('admin.appeals.index'))->assertOk()->assertSee('Produk Uji');
        $this->actingAs($admin)->get(route('admin.appeals.show', $appeal))
            ->assertOk()
            ->assertSee('Produk saya tidak melanggar aturan marketplace.');

        $this->actingAs($admin)->patch(route('admin.appeals.update', $appeal), [
            'status' => AppealStatus::Accepted->value,
            'admin_response' => 'Banding diterima, produk dapat diaktifkan kembali.',
        ])->assertRedirect();

        $appeal->refresh();
        $this->assertSame(AppealStatus::Accepted, $appeal->status);
        $this->assertSame($admin->id, $appeal->reviewed_by);
        $this->assertNotNull($appeal->reviewed_at);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'appeal.accepted',
            'target_id' => $appeal->id,
        ]);
        Notification::assertSentTo($seller, MarketplaceActivityNotification::class);

        // Keputusan final: tidak boleh diubah dan tidak boleh memicu notifikasi ganda.
        $this->actingAs($admin)->patch(route('admin.appeals.update', $appeal), [
            'status' => AppealStatus::Rejected->value,
            'admin_response' => 'Mencoba mengubah keputusan yang sudah final.',
        ])->assertSessionHasErrors('status');

        $this->assertSame(AppealStatus::Accepted, $appeal->fresh()->status);
        Notification::assertSentToTimes($seller, MarketplaceActivityNotification::class, 2);
    }

    public function test_saving_feedback_handling_twice_does_not_duplicate_notification(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create(['role' => UserRole::User]);
        $feedback = Feedback::create([
            'user_id' => $user->id,
            'type' => FeedbackType::Suggestion,
            'title' => 'Saran perbaikan',
            'description' => 'Deskripsi saran perbaikan aplikasi.',
            'status' => FeedbackStatus::Pending,
        ]);

        $payload = [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Terima kasih, saran sudah diterapkan.',
        ];

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), $payload)->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), $payload)->assertRedirect();

        $this->assertDatabaseCount('feedback_handling_logs', 1);
        $this->assertDatabaseCount('admin_activity_logs', 1);
        Notification::assertSentToTimes($user, MarketplaceActivityNotification::class, 1);
    }

    public function test_owner_can_open_appeal_form_for_product_removed_from_public(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);

        $this->actingAs($admin)->delete(route('admin.products.remove', $product), [
            'reason' => 'Produk dihapus dari katalog karena pelanggaran.',
        ])->assertRedirect();

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->actingAs($seller)->get(route('my-products.index'))
            ->assertOk()
            ->assertSee('Ajukan banding');

        $this->actingAs($seller)->get(route('appeals.create', $product))
            ->assertOk()
            ->assertSee('Ajukan banding');
    }

    private function makeProduct(User $seller): Product
    {
        $category = Category::create([
            'name' => 'Kategori '.Str::uuid(),
            'slug' => 'kategori-'.Str::uuid(),
            'is_active' => true,
        ]);

        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk Uji '.Str::random(5),
            'slug' => 'produk-uji-'.Str::random(8),
            'description' => 'Deskripsi produk pengujian.',
            'price' => 10000,
            'condition' => ProductCondition::AsIs,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);
    }
}
