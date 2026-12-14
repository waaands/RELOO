@extends('layouts.app')

@section('title', 'Ajukan Banding Moderasi — RELOO')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="{{ route('my-products.index') }}" class="reloo-link small text-decoration-none">← Kembali ke Produk Saya</a>
            <div class="card surface-card reloo-card p-4 p-lg-5 mt-3">
                <x-page-header
                    eyebrow="Banding Moderasi"
                    title="Ajukan banding"
                    :description="'Produk: '.$product->title"
                />

                <div class="alert alert-warning">
                    <div class="fw-semibold mb-1">Keputusan moderasi yang dibandingi</div>
                    <div class="small">Tindakan: {{ str_replace('_', ' ', $event->action) }} · {{ $event->created_at?->format('d/m/Y H:i') }}</div>
                    @if($event->reason)<div class="mt-2"><strong>Alasan Admin:</strong> {{ $event->reason }}</div>@endif
                </div>

                @if($existingAppeal)
                    <div class="alert alert-info mb-0">
                        Anda sudah mengajukan banding untuk keputusan ini. Status: <strong>{{ $existingAppeal->status->label() }}</strong>.
                        @if($existingAppeal->admin_response)<div class="mt-2"><strong>Tanggapan Admin:</strong> {{ $existingAppeal->admin_response }}</div>@endif
                    </div>
                @else
                    <form method="POST" action="{{ route('appeals.store', $product) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="product_moderation_event_id" value="{{ $event->id }}">
                        <div class="mb-3">
                            <label for="reason" class="form-label fw-semibold">Alasan banding</label>
                            <textarea id="reason" name="reason" rows="6" class="form-control @error('reason') is-invalid @enderror" minlength="10" maxlength="4000" required>{{ old('reason') }}</textarea>
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label for="evidence" class="form-label fw-semibold">Bukti pendukung (opsional)</label>
                            <input id="evidence" name="evidence" type="file" class="form-control @error('evidence') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf">
                            <div class="form-text">Format: JPG, PNG, PDF. Maksimal 5 MB. Banding hanya dapat diajukan satu kali untuk keputusan ini.</div>
                            @error('evidence')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Kirim Banding</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</main>
@endsection
