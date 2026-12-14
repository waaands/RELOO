<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\UserRole;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_marketplace_user_sees_their_unread_count_and_only_their_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->addNotification($user, 'Pesanan baru', unread: true);
        $this->addNotification($user, 'Pesanan selesai', unread: true);
        $this->addNotification($user, 'Pesan lama', unread: false);
        $this->addNotification($otherUser, 'Rahasia akun lain', unread: true);

        $this->actingAs($user)->get(route('home'))->assertOk()
            ->assertSee('aria-label="Notifikasi, 2 belum dibaca"', false)
            ->assertSee('<span class="notification-count" aria-hidden="true" data-notification-badge>2</span>', false)
            ->assertSee('Pesanan baru')
            ->assertSee('Pesanan selesai')
            ->assertSee('Pesan lama')
            ->assertDontSee('Rahasia akun lain');
    }

    public function test_unread_badge_is_hidden_when_zero_and_caps_at_ninety_nine_plus(): void
    {
        $userWithoutUnread = User::factory()->create();
        $this->addNotification($userWithoutUnread, 'Sudah dibaca', unread: false);
        $this->actingAs($userWithoutUnread)->get(route('home'))->assertOk()
            ->assertSee('aria-label="Notifikasi, 0 belum dibaca"', false)
            ->assertDontSee('class="notification-count"', false);

        $userWithManyUnread = User::factory()->create();
        for ($index = 1; $index <= 100; $index++) {
            $this->addNotification($userWithManyUnread, 'Notifikasi '.$index, unread: true, ageInSeconds: $index);
        }

        $this->actingAs($userWithManyUnread)->get(route('home'))->assertOk()
            ->assertSee('aria-label="Notifikasi, 100 belum dibaca"', false)
            ->assertSee('<span class="notification-count" aria-hidden="true" data-notification-badge>99+</span>', false);
    }

    public function test_menu_shows_only_ten_latest_items_in_order_and_does_not_mark_them_read(): void
    {
        $user = User::factory()->create();
        $readNotificationId = null;
        for ($index = 1; $index <= 12; $index++) {
            $notificationId = $this->addNotification(
                $user,
                'Item '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                unread: $index === 12 || $index === 10,
                ageInSeconds: 13 - $index,
            );
            if ($index === 11) {
                $readNotificationId = $notificationId;
            }
        }
        $existingReadAt = DB::table('notifications')->where('id', $readNotificationId)->value('read_at');

        $response = $this->actingAs($user)->get(route('home'))->assertOk();
        $content = $response->getContent();
        preg_match_all('/class="notification-item(?: is-unread)?"/', $content, $renderedItems);
        $this->assertCount(10, $renderedItems[0]);
        $this->assertStringContainsString('Item 12', $content);
        $this->assertStringContainsString('Item 03', $content);
        $this->assertStringNotContainsString('Item 02', $content);
        $this->assertStringNotContainsString('Item 01', $content);
        $this->assertLessThan(strpos($content, 'Item 11'), strpos($content, 'Item 12'));
        $this->assertStringContainsString('notification-item is-unread', $content);
        $this->assertStringContainsString('aria-label="Belum dibaca"', $content);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id, 'read_at' => null]);
        $this->assertSame($existingReadAt, DB::table('notifications')->where('id', $readNotificationId)->value('read_at'));
    }

    public function test_empty_menu_and_admin_navbar_do_not_show_user_notifications(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('Belum ada notifikasi');

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // Admin tetap diblokir dari area marketplace sesuai aturan keamanan.
        $this->actingAs($admin)->get(route('home'))->assertForbidden();

        // Navbar admin tidak boleh menampilkan menu notifikasi milik user marketplace.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('notification-dropdown');
    }

    public function test_only_safe_internal_notification_urls_are_rendered_as_links(): void
    {
        $user = User::factory()->create();
        $this->addNotification($user, 'Tautan internal', unread: true, url: '/my/orders/123');
        $this->addNotification($user, 'Tautan eksternal', unread: true, url: 'https://example.com/phishing');

        $response = $this->actingAs($user)->get(route('home'))->assertOk()
            ->assertSee('data-notification-url="/my/orders/123"', false)
            ->assertSee('Tautan eksternal');

        $externalItemPosition = strpos($response->getContent(), 'Tautan eksternal');
        $externalLinkPosition = strpos($response->getContent(), 'https://example.com/phishing');
        $this->assertFalse($externalLinkPosition !== false && $externalLinkPosition < $externalItemPosition);
        $this->assertStringNotContainsString('href="https://example.com/phishing"', $response->getContent());
    }

    public function test_user_can_mark_their_notification_read_and_receive_only_a_safe_destination(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notificationId = $this->addNotification($user, 'Pesanan baru', unread: true, url: '/my/orders/123');
        $otherNotificationId = $this->addNotification($otherUser, 'Milik lain', unread: true);

        $response = $this->actingAs($user)->postJson(route('notifications.read', $notificationId));

        $response->assertOk()->assertJsonPath('unread_count', 0)->assertJsonPath('navigate_to', '/my/orders/123');
        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
        $this->assertNull(DB::table('notifications')->where('id', $otherNotificationId)->value('read_at'));
        $this->assertSame(2, DB::table('notifications')->count());
    }

    public function test_user_cannot_mark_another_users_notification_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notificationId = $this->addNotification($otherUser, 'Rahasia', unread: true);

        $this->actingAs($user)->postJson(route('notifications.read', $notificationId))->assertNotFound();

        $this->assertNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_mark_all_read_changes_only_unread_notifications_for_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $unreadId = $this->addNotification($user, 'Belum dibaca', unread: true);
        $readId = $this->addNotification($user, 'Sudah dibaca', unread: false);
        $otherId = $this->addNotification($otherUser, 'Akun lain', unread: true);

        $this->actingAs($user)->postJson(route('notifications.read-all'))
            ->assertOk()->assertJsonPath('unread_count', 0);

        $this->assertNotNull(DB::table('notifications')->where('id', $unreadId)->value('read_at'));
        $this->assertNotNull(DB::table('notifications')->where('id', $readId)->value('read_at'));
        $this->assertNull(DB::table('notifications')->where('id', $otherId)->value('read_at'));
        $this->assertSame(3, DB::table('notifications')->count());
    }

    public function test_poll_returns_latest_account_notifications_without_writing_or_creating_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        for ($index = 1; $index <= 12; $index++) {
            $this->addNotification($user, 'Polling '.$index, unread: $index === 12, ageInSeconds: 13 - $index);
        }
        $this->addNotification($otherUser, 'Tidak boleh terlihat', unread: true);
        $readAt = DB::table('notifications')->where('notifiable_id', $user->id)->whereNotNull('read_at')->value('read_at');
        $countBefore = DB::table('notifications')->count();

        $response = $this->actingAs($user)->getJson(route('notifications.poll'));

        $response->assertOk()->assertJsonPath('unread_count', 1)
            ->assertJsonCount(10, 'notifications')
            ->assertJsonPath('notifications.0.title', 'Polling 12')
            ->assertJsonPath('notifications.0.unread', true)
            ->assertJsonMissing(['title' => 'Tidak boleh terlihat']);
        $this->assertSame($countBefore, DB::table('notifications')->count());
        $this->assertSame($readAt, DB::table('notifications')->where('notifiable_id', $user->id)->whereNotNull('read_at')->value('read_at'));
    }

    public function test_invalid_destination_is_marked_read_without_navigation(): void
    {
        $user = User::factory()->create();
        $notificationId = $this->addNotification($user, 'Tautan tidak aman', unread: true, url: 'https://example.com/phishing');

        $this->actingAs($user)->postJson(route('notifications.read', $notificationId))
            ->assertOk()->assertJsonPath('navigate_to', null)->assertJsonPath('unread_count', 0);

        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_non_ajax_read_falls_back_to_a_safe_return_page_when_destination_is_invalid(): void
    {
        $user = User::factory()->create();
        $notificationId = $this->addNotification($user, 'Tautan tidak aman', unread: true, url: 'https://example.com/phishing');

        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost:8000/my/orders')
            ->post(route('notifications.read', $notificationId))
            ->assertRedirect('http://localhost:8000/my/orders');

        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_polling_client_uses_five_second_interval_visibility_guard_and_overlap_guard(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));

        $this->assertIsString($script);
        $this->assertStringContainsString('window.setInterval(poll, 5000)', $script);
        $this->assertStringContainsString('disposed || inFlight || document.visibilityState !== \'visible\'', $script);
        $this->assertStringContainsString('window.clearInterval(pollingTimer)', $script);
        $this->assertStringContainsString('activeController?.abort()', $script);
        $this->assertStringContainsString('window.removeEventListener(\'pagehide\', cleanup)', $script);
    }

    public function test_feedback_response_notification_appears_in_menu_and_opens_the_feedback_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create();
        $feedback = Feedback::create([
            'user_id' => $user->id,
            'type' => FeedbackType::Suggestion,
            'title' => 'Saran menu notifikasi',
            'description' => 'Notifikasi sebaiknya mudah ditemukan dari navbar.',
            'status' => FeedbackStatus::Pending,
        ]);

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Terima kasih, saran sudah kami terapkan.',
        ])->assertRedirect();

        $this->actingAs($user)->get(route('home'))->assertOk()
            ->assertSee('aria-label="Notifikasi, 1 belum dibaca"', false)
            ->assertSee('Laporan Anda diperbarui')
            ->assertSee('Saran menu notifikasi');

        $notificationId = $user->notifications()->firstOrFail()->id;

        $this->actingAs($user)->postJson(route('notifications.read', $notificationId))
            ->assertOk()
            ->assertJsonPath('navigate_to', route('feedback.show', $feedback, false))
            ->assertJsonPath('unread_count', 0);
    }

    public function test_notification_endpoints_require_a_marketplace_user(): void
    {
        $this->get(route('notifications.poll'))->assertRedirect(route('login'));

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->getJson(route('notifications.poll'))->assertForbidden();

        $middleware = app('router')->getRoutes()->getByName('notifications.read-all')->gatherMiddleware();
        $this->assertContains('web', $middleware);
        $this->assertContains('auth', $middleware);
        $this->assertContains('user', $middleware);
    }

    private function addNotification(
        User $user,
        string $title,
        bool $unread,
        int $ageInSeconds = 0,
        ?string $url = '/my/orders/1',
    ): string {
        $createdAt = now()->subSeconds($ageInSeconds);
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\MarketplaceActivityNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => $title,
                'message' => 'Isi '.$title,
                'activity' => 'order.created',
                'url' => $url,
                'order_id' => null,
                'conversation_id' => null,
                'message_id' => null,
                'actor_id' => null,
                'actor_name' => null,
            ], JSON_THROW_ON_ERROR),
            'read_at' => $unread ? null : now()->subDay()->toDateTimeString(),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $id;
    }
}
