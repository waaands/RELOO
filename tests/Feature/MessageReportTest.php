<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\Message;
use App\Models\Product;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class MessageReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    public function test_user_can_report_a_specific_message_and_admin_only_sees_reported_context(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);
        $conversation = Conversation::create([
            'buyer_id' => $reporter->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->title,
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $reporter->id,
            'body' => 'PESAN PRIBADI PELAPOR YANG TIDAK BOLEH DILIHAT ADMIN.',
        ]);
        $privateMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'PESAN LAIN YANG TIDAK DILAPORKAN.',
        ]);
        $reportedMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'PESAN YANG DILAPORKAN DAN HARUS TERLIHAT ADMIN.',
        ]);

        $this->actingAs($reporter)->get(route('conversations.messages.report.create', [$conversation, $reportedMessage]))
            ->assertOk()
            ->assertSee('PESAN YANG DILAPORKAN DAN HARUS TERLIHAT ADMIN.')
            ->assertSee($seller->name)
            ->assertDontSee('PESAN LAIN YANG TIDAK DILAPORKAN.');

        $this->post(route('conversations.messages.report.store', [$conversation, $reportedMessage]), [
            'category' => 'Pelecehan / ancaman',
            'description' => 'Pesan ini berisi ancaman kepada pembeli.',
        ])->assertRedirect(route('feedback.index'));

        $feedback = Feedback::firstOrFail();
        $this->assertSame(FeedbackType::MessageReport, $feedback->type);
        $this->assertSame($reporter->id, $feedback->user_id);
        $this->assertSame($reportedMessage->id, $feedback->reported_message_id);
        $this->assertSame($conversation->id, $feedback->reported_conversation_id);
        $this->assertSame($seller->id, $feedback->reported_message_sender_id);
        $this->assertSame($seller->name, $feedback->reported_message_sender_name);
        $this->assertSame('PESAN YANG DILAPORKAN DAN HARUS TERLIHAT ADMIN.', $feedback->reported_message_body);
        $this->assertSame($product->title, $feedback->reported_conversation_product_title);
        $this->assertSame(FeedbackStatus::Pending, $feedback->status);

        $this->actingAs($reporter)->get(route('feedback.show', $feedback))
            ->assertOk()
            ->assertSee('PESAN YANG DILAPORKAN DAN HARUS TERLIHAT ADMIN.')
            ->assertDontSee('PESAN LAIN YANG TIDAK DILAPORKAN.');

        $this->actingAs($admin)->get(route('admin.feedback.index'))
            ->assertOk()
            ->assertSee('Laporan pesan dari '.$seller->name);

        $this->actingAs($admin)->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Pesan yang Dilaporkan')
            ->assertSee('PESAN YANG DILAPORKAN DAN HARUS TERLIHAT ADMIN.')
            ->assertSee($seller->name)
            ->assertSee($reporter->name)
            ->assertDontSee('PESAN LAIN YANG TIDAK DILAPORKAN.')
            ->assertDontSee('PESAN PRIBADI PELAPOR YANG TIDAK BOLEH DILIHAT ADMIN.');

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Laporan pesan sudah ditindaklanjuti.',
        ])->assertRedirect();

        $this->assertDatabaseHas('feedback_handling_logs', [
            'feedback_id' => $feedback->id,
            'to_status' => FeedbackStatus::Resolved->value,
        ]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'feedback.handled',
            'target_id' => $feedback->id,
        ]);
        Notification::assertSentTo($reporter, MarketplaceActivityNotification::class);

        // Pesan yang dilaporkan boleh dihapus dari penyimpanan operasional, tetapi laporan tetap utuh.
        $reportedMessage->delete();
        $privateMessage->delete();
        $this->assertDatabaseHas('feedbacks', ['id' => $feedback->id]);

        $this->actingAs($admin)->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('PESAN YANG DILAPORKAN DAN HARUS TERLIHAT ADMIN.');
    }

    public function test_report_cannot_be_created_for_own_message_or_outside_participant(): void
    {
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $other = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);
        $conversation = Conversation::create([
            'buyer_id' => $reporter->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->title,
        ]);
        $ownMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $reporter->id,
            'body' => 'Pesan milik sendiri.',
        ]);
        $sellerMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Pesan penjual.',
        ]);

        $this->actingAs($reporter)->get(route('conversations.messages.report.create', [$conversation, $ownMessage]))->assertForbidden();
        $this->actingAs($reporter)->post(route('conversations.messages.report.store', [$conversation, $ownMessage]), [
            'category' => 'Spam / penipuan',
            'description' => 'Percobaan melaporkan pesan sendiri.',
        ])->assertForbidden();

        $this->actingAs($other)->get(route('conversations.messages.report.create', [$conversation, $sellerMessage]))->assertNotFound();
        $this->actingAs($other)->post(route('conversations.messages.report.store', [$conversation, $sellerMessage]), [
            'category' => 'Spam / penipuan',
            'description' => 'Percobaan melaporkan percakapan orang lain.',
        ])->assertNotFound();

        $this->assertDatabaseCount('feedbacks', 0);
    }

    public function test_guest_cannot_open_message_report_form(): void
    {
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);
        $conversation = Conversation::create([
            'buyer_id' => $reporter->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Pesan penjual.',
        ]);

        $this->get(route('conversations.messages.report.create', [$conversation, $message]))
            ->assertRedirect(route('login'));
    }

    public function test_message_report_survives_sender_account_anonymization(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $reporter = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller);
        $conversation = Conversation::create([
            'buyer_id' => $reporter->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->title,
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Pesan yang tetap dapat ditinjau setelah akun dihapus.',
        ]);

        $feedback = Feedback::create([
            'user_id' => $reporter->id,
            'type' => FeedbackType::MessageReport,
            'product_id' => $product->id,
            'reported_message_id' => $message->id,
            'reported_conversation_id' => $conversation->id,
            'reported_message_sender_id' => $seller->id,
            'reported_message_sender_name' => $seller->name,
            'reported_message_sender_email' => $seller->email,
            'reported_message_type' => 'text',
            'reported_message_body' => $message->body,
            'reported_message_sent_at' => $message->created_at,
            'reported_conversation_product_title' => $product->title,
            'category' => 'Pelecehan / ancaman',
            'title' => 'Laporan pesan dari '.$seller->name,
            'description' => 'Laporan pesan yang harus tetap tersedia.',
            'status' => FeedbackStatus::Pending,
        ]);

        app(AccountDeletionService::class)->delete($admin, $seller);

        $this->assertDatabaseHas('feedbacks', [
            'id' => $feedback->id,
            'reported_message_id' => $message->id,
            'reported_message_sender_name' => 'Akun Tidak Ditemukan',
            'product_id' => null,
        ]);
        $this->assertDatabaseHas('messages', ['id' => $message->id]);

        $this->actingAs($admin)->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Pesan yang tetap dapat ditinjau setelah akun dihapus.')
            ->assertDontSee($seller->email)
            ->assertSee('Akun Tidak Ditemukan');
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
            'description' => 'Deskripsi produk pengujian laporan pesan.',
            'price' => 10000,
            'condition' => ProductCondition::AsIs,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);
    }
}
