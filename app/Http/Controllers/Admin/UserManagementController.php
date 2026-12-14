<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $users = User::query()->where('role', UserRole::User->value)
            ->withCount(['products', 'buyerOrders', 'sellerOrders'])
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    public function show(User $user): View
    {
        $this->ensureMarketplaceUser($user);
        $user->loadCount(['products', 'buyerOrders', 'sellerOrders']);

        return view('admin.users.show', [
            'managedUser' => $user,
            'products' => $user->products()->withTrashed()->with('category')->latest()->limit(10)->get(),
            'transactions' => Order::query()->with(['buyer', 'seller'])->where(fn ($query) => $query->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))->latest()->limit(10)->get(),
        ]);
    }

    public function edit(User $user): View
    {
        $this->ensureMarketplaceUser($user);

        return view('admin.users.edit', [
            'managedUser' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureMarketplaceUser($user);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user->update($validated);

        return redirect()->route('admin.users.show', $user)->with('success', 'Informasi pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user, AccountDeletionService $deletions): RedirectResponse
    {
        $this->ensureMarketplaceUser($user);

        try {
            $deletions->delete($request->user(), $user);
        } catch (LogicException $exception) {
            return redirect()->route('admin.users.show', $user)->with('error', 'Akun tidak dapat dihapus.');
        }

        return redirect()->route('admin.users.index')->with('success', 'Akun User berhasil dianonimkan.');
    }

    private function ensureMarketplaceUser(User $user): void
    {
        abort_unless($user->role === UserRole::User, 404);
    }
}
