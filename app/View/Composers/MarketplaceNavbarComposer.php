<?php

namespace App\View\Composers;

use App\Enums\UserRole;
use App\Services\MarketplaceNotificationMenu;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MarketplaceNavbarComposer
{
    public function __construct(private readonly MarketplaceNotificationMenu $menu) {}

    public function compose(View $view): void
    {
        $user = Auth::user();
        $navbarNotifications = collect();
        $unreadNotificationCount = 0;

        if ($user?->role === UserRole::User) {
            $menu = $this->menu->forUser($user);
            $navbarNotifications = collect($menu['notifications']);
            $unreadNotificationCount = $menu['unread_count'];
        }

        $view->with(compact('navbarNotifications', 'unreadNotificationCount'));
    }
}
