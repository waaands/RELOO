@extends('layouts.admin')

@section('title', 'Detail Laporan — RELOO')
@section('page-heading', 'Detail Laporan')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header :title="$feedback->title" :description="$feedback->type->label().' · Dikirim '.$feedback->created_at?->format('d/m/Y H:i')">
        <x-slot:actions><a href="{{ route('admin.feedback.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a></x-slot:actions>
    </x-admin.page-header>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card admin-table-card p-4 mb-4">
                <h2 class="h6 fw-bold">Deskripsi</h2>
                <p style="white-space: pre-line">{{ $feedback->description }}</p>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted-reloo">Pelapor</dt><dd class="col-sm-8">{{ $feedback->user?->name ?? 'Akun Tidak Ditemukan' }} ({{ $feedback->user?->email ?? '-' }})</dd>
                    <dt class="col-sm-4 text-muted-reloo">Jenis</dt><dd class="col-sm-8">{{ $feedback->type->label() }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Kategori</dt><dd class="col-sm-8">{{ $feedback->category ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Status</dt><dd class="col-sm-8"><x-status-badge :status="$feedback->status->value" :label="$feedback->status->label()" /></dd>
                    <dt class="col-sm-4 text-muted-reloo">Produk terkait</dt><dd class="col-sm-8">@if($feedback->product)<a href="{{ route('admin.products.show', $feedback->product) }}">{{ $feedback->product->title }}</a>@else — @endif</dd>
                </dl>
                @if($feedback->attachments->isNotEmpty())
                    <hr>
                    <h3 class="h6 fw-bold">Lampiran</h3>
                    <ul class="mb-0 ps-3">@foreach($feedback->attachments as $attachment)<li><a href="{{ route('admin.feedback.attachments.show', [$feedback, $attachment]) }}" target="_blank" rel="noopener">{{ $attachment->original_name }}</a></li>@endforeach</ul>
                @endif
            </div>

            @if($feedback->type === \App\Enums\FeedbackType::MessageReport)
                <div class="card admin-table-card p-4 mb-4">
                    <h2 class="h6 fw-bold">Pesan yang Dilaporkan</h2>
                    <p class="small text-muted-reloo">Hanya pesan yang dipilih pelapor yang ditampilkan. Percakapan pribadi lainnya tidak dapat diakses dari laporan ini.</p>
                    <dl class="row mb-3 small">
                        <dt class="col-sm-4 text-muted-reloo">Pengirim pesan</dt><dd class="col-sm-8">{{ $feedback->reportedSenderName() }} ({{ $feedback->reportedSenderEmail() ?? '-' }})</dd>
                        <dt class="col-sm-4 text-muted-reloo">Waktu pesan</dt><dd class="col-sm-8">{{ $feedback->reported_message_sent_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted-reloo">Konteks produk</dt><dd class="col-sm-8">{{ $feedback->reported_conversation_product_title ?? $feedback->product?->title ?? '—' }}</dd>
                    </dl>
                    <div class="border rounded-3 p-3 bg-light">
                        @if($feedback->reported_message_type === 'product_context')<div class="small text-muted-reloo">Pesan konteks produk</div>@endif
                        <div style="white-space: pre-line">{{ $feedback->reported_message_body ?: '[Tidak ada teks pesan]' }}</div>
                        @if($feedback->reported_message_image_path)
                            <div class="mt-2"><a href="{{ route('admin.feedback.reported-image', $feedback) }}" target="_blank" rel="noopener">Lihat lampiran gambar pesan</a></div>
                        @endif
                    </div>
                </div>
            @endif

            @if($feedback->product)
                <div class="card admin-table-card p-4 mb-4">
                    <h2 class="h6 fw-bold">Konteks Produk Terlapor</h2>
                    <div class="small text-muted-reloo mb-2">Penjual: {{ $feedback->product->seller?->name ?? 'Akun Tidak Ditemukan' }} · Status: {{ $feedback->product->trashed() ? 'Dihapus dari publik' : $feedback->product->status->value }}</div>
                    @if(! $feedback->product->trashed())
                        <div class="d-flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.products.moderate', $feedback->product) }}" class="d-flex flex-column gap-2" style="min-width:260px">
                                @csrf
                                <select name="status" class="form-select form-select-sm" aria-label="Status moderasi"><option value="hidden">Sembunyikan</option><option value="inactive">Nonaktifkan</option><option value="active">Aktifkan</option></select>
                                <input name="reason" class="form-control form-control-sm" required minlength="10" maxlength="1500" placeholder="Alasan moderasi (wajib)">
                                <button class="btn btn-primary btn-sm" type="submit">Moderasi Produk</button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.remove', $feedback->product) }}" class="d-flex flex-column gap-2" style="min-width:260px">
                                @csrf
                                @method('DELETE')
                                <input name="reason" class="form-control form-control-sm" required minlength="10" maxlength="1500" placeholder="Alasan hapus dari katalog (wajib)">
                                <button class="btn btn-outline-danger btn-sm" type="submit">Hapus dari Katalog</button>
                            </form>
                        </div>
                        <p class="small text-muted-reloo mt-2 mb-0">Tindakan moderasi akan dicatat ke riwayat moderasi produk dan log aktivitas admin. Transaksi/chat tidak diubah.</p>
                    @else
                        <p class="small text-muted-reloo mb-0">Produk sudah dihapus dari katalog publik. Riwayat tetap tersedia.</p>
                    @endif
                </div>
            @endif

            <div class="card admin-table-card p-4">
                <h2 class="h6 fw-bold">Riwayat Penanganan</h2>
                @forelse($feedback->handlingLogs as $log)
                    <div class="border-start border-2 ps-3 mb-3">
                        <div class="small text-muted-reloo">{{ $log->created_at?->format('d/m/Y H:i') }} · {{ $log->actor_name }}</div>
                        <div class="fw-semibold">Status: {{ $log->to_status?->label() ?? $log->to_status }}</div>
                        @if($log->response)<div style="white-space: pre-line">{{ $log->response }}</div>@endif
                    </div>
                @empty
                    <p class="text-muted-reloo mb-0">Belum ada riwayat penanganan.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card admin-table-card p-4">
                <h2 class="h6 fw-bold">Tanggapi / Ubah Status</h2>
                <form method="POST" action="{{ route('admin.feedback.update', $feedback) }}">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $feedback->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="admin_response" class="form-label fw-semibold">Tanggapan Admin</label>
                        <textarea id="admin_response" name="admin_response" rows="6" class="form-control @error('admin_response') is-invalid @enderror" required minlength="5" maxlength="4000">{{ old('admin_response', $feedback->admin_response) }}</textarea>
                        @error('admin_response')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan Penanganan</button>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
