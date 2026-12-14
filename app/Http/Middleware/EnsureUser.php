<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Services\MarketplaceNotificationMenu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUser
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_active && $request->user()?->role === UserRole::User, 403);

        if ($request->isMethod('GET') && ! $request->ajax() && ! $request->expectsJson()) {
            app(MarketplaceNotificationMenu::class)->markUrlNotificationsRead($request->user(), $request->getPathInfo());
        }

        return $next($request);
    }
}
