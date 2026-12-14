@extends('layouts.admin')

@section('title', 'Detail Banding — RELOO')
@section('page-heading', 'Detail Banding')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header title="Detail Banding Moderasi" :description="$appeal->product?->title ?? 'Produk'">
        <x-slot:actions><a href="{{ route('admin.appeals.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a></x-slot:actions>
    </x-admin.page-header>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card admin-table-card p-4 mb-4">
                <h2 class="h6 fw-bold">Informasi Banding</h2>
                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted-reloo">Produk</dt><dd class="col-sm-8">@if($appeal->product)<a href="{{ route('admin.products.show', $appeal->product) }}">{{ $appeal->product->title }}</a>@else Produk dihapus @endif</dd>
                    <dt class="col-sm-4 text-muted-reloo">Penjual</dt><dd class="col-sm-8">{{ $appeal->user?->name ?? 'Akun Tidak Ditemukan' }} ({{ $appeal->user?->email ?? '-' }})</dd>
                    <dt class="col-sm-4 text-muted-reloo">Keputusan asal</dt><dd class="col-sm-8">{{ str_replace('_', ' ', $appeal->moderationEvent?->action ?? '-') }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Alasan moderasi</dt><dd class="col-sm-8">{{ $appeal->moderationEvent?->reason ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Status banding</dt><dd class="col-sm-8"><x-status-badge :status="$appeal->status->value" :label="$appeal->status->label()" /></dd>
                </dl>
                <hr>
                <h3 class="h6 fw-bold">Alasan Banding Penjual</h3>
                <p style="white-space: pre-line">{{ $appeal->reason }}</p>
                @if($appeal->evidence_path)
                    <p class="mb-0"><a href="{{ route('admin.appeals.evidence.show', $appeal) }}" target="_blank" rel="noopener">Lihat bukti lampiran ({{ $appeal->evidence_original_name }})</a></p>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card admin-table-card p-4">
                <h2 class="h6 fw-bold">Keputusan Admin</h2>
                @if($appeal->status->value !== 'pending')
                    <div class="alert alert-info">Banding sudah diputuskan: <strong>{{ $appeal->status->label() }}</strong>@if($appeal->reviewer) oleh {{ $appeal->reviewer->name }}@endif.</div>
                    @if($appeal->admin_response)<p style="white-space: pre-line">{{ $appeal->admin_response }}</p>@endif
                @else
                    <form method="POST" action="{{ route('admin.appeals.update', $appeal) }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="status" class="form-label fw-semibold">Keputusan</label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                <option value="accepted" @selected(old('status')==='accepted')>Terima banding</option>
                                <option value="rejected" @selected(old('status')==='rejected')>Tolak banding</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="admin_response" class="form-label fw-semibold">Tanggapan/keputusan</label>
                            <textarea id="admin_response" name="admin_response" rows="6" class="form-control @error('admin_response') is-invalid @enderror" required minlength="5" maxlength="4000">{{ old('admin_response') }}</textarea>
                            <div class="form-text">Keputusan banding tidak otomatis mengubah status produk. Ubah status produk secara terpisah jika diperlukan.</div>
                            @error('admin_response')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary" type="submit">Simpan Keputusan</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</main>
@endsection
