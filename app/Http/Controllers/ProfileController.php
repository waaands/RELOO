<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $activeStatuses = [
            OrderStatus::PendingConfirmation,
            OrderStatus::Confirmed,
            OrderStatus::ReadyForHandover,
        ];

        return view('profile.show', [
            'user' => $user,
            'summary' => [
                'completed' => Order::query()
                    ->where(fn ($query) => $query->where('buyer_id', $user->getKey())->orWhere('seller_id', $user->getKey()))
                    ->where('status', OrderStatus::Completed)
                    ->count(),
                'active' => Order::query()
                    ->where(fn ($query) => $query->where('buyer_id', $user->getKey())->orWhere('seller_id', $user->getKey()))
                    ->whereIn('status', $activeStatuses)
                    ->count(),
                'purchases' => Order::query()
                    ->where('buyer_id', $user->getKey())
                    ->where('status', OrderStatus::Completed)
                    ->count(),
                'sales' => Order::query()
                    ->where('seller_id', $user->getKey())
                    ->where('status', OrderStatus::Completed)
                    ->count(),
            ],
        ]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:255', Rule::unique('users', 'student_id')->ignore($request->user())],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $oldAvatarPath = $user->avatar_path;
        $newAvatarPath = null;

        if ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->storePublicly('avatars', 'public');

            if (! is_string($newAvatarPath)) {
                throw new RuntimeException('Foto profil gagal disimpan.');
            }
        }

        unset($validated['avatar'], $validated['remove_avatar']);

        if ($newAvatarPath !== null) {
            $validated['avatar_path'] = $newAvatarPath;
        } elseif ($request->boolean('remove_avatar')) {
            $validated['avatar_path'] = null;
        }

        try {
            $user->update($validated);
        } catch (Throwable $exception) {
            if ($newAvatarPath !== null) {
                Storage::disk('public')->delete($newAvatarPath);
            }

            throw $exception;
        }

        if ($oldAvatarPath !== null && $oldAvatarPath !== $user->avatar_path) {
            Storage::disk('public')->delete($oldAvatarPath);
        }

        return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return redirect()->route('profile.show')->with('success', 'Password berhasil diperbarui.');
    }
}
