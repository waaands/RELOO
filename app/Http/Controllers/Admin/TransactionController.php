<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $orders = Order::query()->with(['buyer', 'seller', 'meetingPoint', 'items'])
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('order_number', 'like', '%'.$search.'%')
                ->orWhereHas('buyer', fn ($buyer) => $buyer->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                ->orWhereHas('seller', fn ($seller) => $seller->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.transactions.index', ['orders' => $orders, 'filters' => $filters, 'statuses' => OrderStatus::cases()]);
    }

    public function show(Order $order): View
    {
        $order->load(['buyer', 'seller', 'meetingPoint', 'items.product' => fn ($query) => $query->withTrashed()]);

        return view('admin.transactions.show', [
            'order' => $order,
        ]);
    }
}
