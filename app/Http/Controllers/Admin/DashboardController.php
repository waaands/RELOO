<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeedbackStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = User::query()->where('role', UserRole::User->value)->count();

        return view('admin.dashboard', [
            'stats' => [
                'users' => $user,
                'products' => Product::withTrashed()->count(),
                'activeProducts' => Product::query()->where('status', ProductStatus::Active->value)->where('stock', '>', 0)->count(),
                'categories' => Category::count(),
                'transactions' => Order::count(),
                'completedTransactions' => Order::query()->where('status', OrderStatus::Completed->value)->count(),
                'cancelledTransactions' => Order::query()->where('status', OrderStatus::Cancelled->value)->count(),
                'pendingReports' => Feedback::query()->where('status', FeedbackStatus::Pending->value)->count(),
            ],
            'chart' => $this->chartData(),
            'recentOrders' => Order::query()->with(['buyer', 'seller'])->latest()->limit(5)->get(),
            'recentProducts' => Product::withTrashed()->with(['seller', 'category'])->latest()->limit(5)->get(),
            'recentFeedbacks' => Feedback::query()->with(['user', 'product'])->latest()->limit(5)->get(),
            'recentActivities' => AdminActivityLog::query()->latest()->limit(5)->get(),
        ]);
    }

    /**
     * Actual transaction and product creation counts for the last six months.
     *
     * @return array{labels: list<string>, orders: list<int>, products: list<int>}
     */
    private function chartData(): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $end = now()->endOfMonth();

        $orderCounts = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at'])
            ->countBy(fn (Order $order): string => $order->created_at->format('Y-m'));

        $productCounts = Product::withTrashed()
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at'])
            ->countBy(fn (Product $product): string => $product->created_at->format('Y-m'));

        $labels = [];
        $orders = [];
        $products = [];
        $cursor = $start->copy();

        for ($month = 0; $month < 6; $month++) {
            $key = $cursor->format('Y-m');
            $labels[] = $cursor->translatedFormat('M Y');
            $orders[] = (int) ($orderCounts[$key] ?? 0);
            $products[] = (int) ($productCounts[$key] ?? 0);
            $cursor->addMonth();
        }

        return [
            'labels' => $labels,
            'orders' => $orders,
            'products' => $products,
        ];
    }
}
