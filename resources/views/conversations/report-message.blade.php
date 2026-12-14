@extends('layouts.app')

@section('title', 'Laporkan Pesan Chat — RELOO')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="{{ route('conversations.show', $conversation) }}" class="reloo-link small text-decoration-none">← Kembali ke percakapan</a>
            <div class="card surface-card reloo-card p-4 p-lg-5 mt-3">
                <x-page-header
                    eyebrow="Laporan Pesan Chat"
                    title="Laporkan pesan"
                    description="Laporan hanya menampilkan pesan yang Anda pilih beserta konteks percakapan yang diperlukan. Admin tidak dapat membuka seluruh percakapan pribadi Anda."
                />

                <div class="border rounded-3 p-3 mb-4 bg-light">
                    <div class="small text-muted-reloo mb-1">Pesan dari {{ $reportedUser?->name ?? 'Akun Tidak Ditemukan' }} · {{ $message->createdAtInDisplayTimezone()?->format('d/m/Y H:i') }}</div>
                    @if(! empty($message->image_path))
                        <div class="small fw-semibold">[Lampiran gambar]</div>
                    @endif
                    @if($message->body && $message->body !== '[Gambar]')
                        <div style="white-space: pre-line">{{ $message->body }}</div>
                    @endif
                    <div class="small text-muted-reloo mt-2">Konteks produk: {{ $conversation->product?->title ?? $conversation->product_name_snapshot ?? 'Tidak tersedia' }}</div>
                </div>

                <form method="POST" action="{{ route('conversations.messages.report.store', [$conversation, $message]) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="category" class="form-label fw-semibold">Alasan laporan</label>
                        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">Pilih alasan</option>
                            @foreach($reasons as $reason)
                                <option value="{{ $reason }}" @selected(old('category') === $reason)>{{ $reason }}</option>
                            @endforeach
                        </select>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold">Keterangan</label>
                        <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror" minlength="10" maxlength="4000" required>{{ old('description') }}</textarea>
                        <div class="form-text">Jelaskan alasan pelaporan dengan jelas (minimal 10 karakter).</div>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger">Kirim laporan</button>
                        <a href="{{ route('conversations.show', $conversation) }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
