@extends('layouts.admin')

@section('title', 'Riwayat Aktivitas — RELOO')
@section('page-heading', 'Riwayat Aktivitas')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header title="Riwayat Aktivitas" description="Catatan tindakan administrasi RELOO." />
    <div class="card admin-table-card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-4">Waktu</th><th>Pelaku</th><th>Tindakan</th><th>Target</th><th class="pe-4">Alasan</th></tr></thead><tbody>
        @forelse ($entries as $entry)<tr><td class="ps-4 text-nowrap">{{ $entry->created_at->format('d/m/Y H:i') }}</td><td>{{ $entry->actorNameForDisplay() }}@if($entry->actorEmailForDisplay())<div class="small text-muted-reloo">{{ $entry->actorEmailForDisplay() }}</div>@endif</td><td>{{ str_replace(['.', '_'], [' · ', ' '], $entry->action) }}</td><td>{{ $entry->targetLabelForDisplay() }}</td><td class="pe-4">{{ $entry->reason ?? '—' }}</td></tr>@empty<tr><td colspan="5" class="p-0 border-0"><x-empty-state icon="clock" title="Belum ada aktivitas" description="Aktivitas administrasi akan tercatat di sini." /></td></tr>@endforelse
    </tbody></table></div></div><div class="admin-pagination">{{ $entries->links('pagination::bootstrap-5') }}</div>
</main>
@endsection
