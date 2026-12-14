@extends('layouts.app')

@section('title', 'Kirim Laporan & Masukan — RELOO')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="{{ route('feedback.index') }}" class="reloo-link small text-decoration-none">← Kembali ke riwayat</a>
            <div class="card surface-card reloo-card p-4 p-lg-5 mt-3">
                <x-page-header
                    eyebrow="Laporan & Masukan"
                    title="Kirim laporan / masukan"
                    description="Gunakan formulir ini untuk mengirim saran, kritik, laporan bug, atau laporan produk. Identitas pengirim diambil dari akun Anda yang sedang login."
                />

                <form method="POST" action="{{ route('feedback.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="type" class="form-label fw-semibold">Jenis</label>
                        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
                            @foreach($feedbackTypes as $case)
                                <option value="{{ $case->value }}" @selected(old('type', $type) === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div id="product-report-fields" class="{{ old('type', $type) === 'product_report' ? '' : 'd-none' }}">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Produk yang dilaporkan</label>
                            @if($product)
                                <input type="hidden" name="product_id" value="{{ old('product_id', $product->id) }}">
                                <div class="form-control bg-light">{{ $product->title }} <span class="text-muted-reloo">(ID #{{ $product->id }})</span></div>
                                <div class="form-text">Produk dipilih dari halaman produk.</div>
                            @else
                                <input type="number" name="product_id" value="{{ old('product_id') }}" class="form-control @error('product_id') is-invalid @enderror" min="1" placeholder="ID produk (buka dari halaman produk lalu klik Laporkan Produk)">
                                <div class="form-text">Untuk laporan produk, buka halaman produk terkait lalu gunakan tombol "Laporkan Produk".</div>
                            @endif
                            @error('product_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label fw-semibold">Kategori/alasan laporan</label>
                            <select id="category" name="category" class="form-select @error('category') is-invalid @enderror">
                                <option value="">Pilih kategori</option>
                                @foreach($productReportCategories as $category)
                                    <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Judul</label>
                        <input id="title" name="title" type="text" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" maxlength="150" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="description" name="description" rows="6" class="form-control @error('description') is-invalid @enderror" minlength="10" maxlength="4000" required>{{ old('description') }}</textarea>
                        <div class="form-text">Jelaskan detail masalah/masukan dengan jelas (minimal 10 karakter).</div>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="attachment" class="form-label fw-semibold">Lampiran / bukti (opsional)</label>
                        <input id="attachment" name="attachment" type="file" class="form-control @error('attachment') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="form-text">Format: JPG, PNG, PDF. Maksimal 5 MB.</div>
                        @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Kirim</button>
                        <a href="{{ route('feedback.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const type = document.getElementById('type');
    const fields = document.getElementById('product-report-fields');
    function sync() {
        const isProductReport = type.value === 'product_report';
        fields.classList.toggle('d-none', !isProductReport);
        fields.querySelectorAll('input, select, textarea').forEach((el) => {
            el.disabled = !isProductReport;
        });
    }
    type.addEventListener('change', sync);
    sync();
});
</script>
@endsection
