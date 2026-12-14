<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\MeetingPoint;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeetingPointController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
        ]);
        $points = MeetingPoint::query()
            ->withCount('orders')
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('location_detail', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%')))
            ->when(($filters['status'] ?? 'all') !== 'all', fn ($query) => $query->where('is_active', ($filters['status'] ?? 'all') === 'active'))
            ->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.meeting-points.index', compact('points', 'filters'));
    }

    public function create(): View
    {
        return view('admin.meeting-points.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($request, $validated): void {
            $point = MeetingPoint::create($validated);
            AdminActivityLog::record($request->user(), 'meeting_point.created', 'meeting_point', $point->getKey(), $point->name);
        });

        return redirect()->route('admin.meeting-points.index')->with('success', 'Lokasi pertemuan berhasil ditambahkan.');
    }

    public function edit(MeetingPoint $meetingPoint): View
    {
        $meetingPoint->loadCount('orders');

        return view('admin.meeting-points.edit', compact('meetingPoint'));
    }

    public function update(Request $request, MeetingPoint $meetingPoint): RedirectResponse
    {
        $validated = $this->validated($request, $meetingPoint);

        DB::transaction(function () use ($request, $meetingPoint, $validated): void {
            $lockedPoint = MeetingPoint::query()->lockForUpdate()->findOrFail($meetingPoint->getKey());
            $original = $lockedPoint->only(['name', 'description', 'location_detail', 'is_active', 'sort_order']);

            if ($this->isFallbackMeetingPoint($lockedPoint)
                && ($validated['name'] !== $lockedPoint->name || ! (bool) $validated['is_active'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'meeting_point' => 'Titik pertemuan Lainnya tidak dapat diganti nama atau dinonaktifkan.',
                ]);
            }

            $lockedPoint->update($validated);

            $changes = [];
            if ($original['name'] !== $lockedPoint->name) {
                $changes[] = 'Nama: '.$original['name'].' → '.$lockedPoint->name.'.';
            }
            if ($original['location_detail'] !== $lockedPoint->location_detail) {
                $changes[] = 'Alamat diperbarui.';
            }
            if ($original['description'] !== $lockedPoint->description) {
                $changes[] = 'Deskripsi diperbarui.';
            }
            if ((bool) $original['is_active'] !== (bool) $lockedPoint->is_active) {
                $changes[] = 'Status: '.($original['is_active'] ? 'aktif' : 'nonaktif').' → '.($lockedPoint->is_active ? 'aktif' : 'nonaktif').'.';
            }
            if ((int) $original['sort_order'] !== (int) $lockedPoint->sort_order) {
                $changes[] = 'Urutan: '.$original['sort_order'].' → '.$lockedPoint->sort_order.'.';
            }

            AdminActivityLog::record(
                $request->user(),
                'meeting_point.updated',
                'meeting_point',
                $lockedPoint->getKey(),
                $lockedPoint->name,
                $changes === [] ? 'Data lokasi pertemuan diperbarui.' : implode(' ', $changes)
            );
        });

        return redirect()->route('admin.meeting-points.index')->with('success', 'Lokasi pertemuan berhasil diperbarui.');
    }

    public function destroy(Request $request, MeetingPoint $meetingPoint): RedirectResponse
    {
        DB::transaction(function () use ($request, $meetingPoint): void {
            $lockedPoint = MeetingPoint::query()->lockForUpdate()->findOrFail($meetingPoint->getKey());

            if ($this->isFallbackMeetingPoint($lockedPoint)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'meeting_point' => 'Titik pertemuan Lainnya tidak dapat dihapus.',
                ]);
            }

            // Transaksi lama menyimpan snapshot nama/detail lokasi. Lepaskan relasi
            // agar lokasi dapat dihapus tanpa mengubah atau merusak detail transaksi.
            $affectedOrders = Order::query()
                ->where('meeting_point_id', $lockedPoint->getKey())
                ->update(['meeting_point_id' => null]);

            $pointName = $lockedPoint->name;
            $lockedPoint->delete();

            AdminActivityLog::record(
                $request->user(),
                'meeting_point.deleted',
                'meeting_point',
                $lockedPoint->getKey(),
                $pointName,
                'Lokasi dihapus. '.number_format($affectedOrders).' transaksi tetap menyimpan snapshot lokasi.'
            );
        });

        return redirect()->route('admin.meeting-points.index')->with('success', 'Lokasi pertemuan berhasil dihapus. Snapshot lokasi pada transaksi lama tetap tersimpan.');
    }

    private function isFallbackMeetingPoint(MeetingPoint $meetingPoint): bool
    {
        return mb_strtolower(trim($meetingPoint->name)) === 'lainnya';
    }

    private function validated(Request $request, ?MeetingPoint $meetingPoint = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('meeting_points', 'name')->ignore($meetingPoint)],
            'description' => ['nullable', 'string', 'max:2000'],
            'location_detail' => ['required', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);
    }
}
