@extends('layouts.app')

@section('title', 'Laporan & Masukan Saya — RELOO')

@section('content')
<main class="container py-5">
    <x-page-header
        eyebrow="Laporan & Masukan"
        title="Riwayat Laporan Saya"
        description="Pantau status saran, kritik, bug, dan laporan produk yang Anda kirim."
    >
        <x-slot:actions>
            <a href="{{ route('feedback.create', ['type' => 'suggestion']) }}" class="btn btn-primary">Buat Masukan</a>
            <a href="{{ route('feedback.create', ['type' => 'product_report']) }}" class="btn btn-outline-primary">Laporkan Produk</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card surface-card reloo-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th class="ps-4">Judul</th><th>Jenis</th><th>Produk</th><th>Status</th><th>Tanggal</th><th class="pe-4"></th></tr></thead>
                <tbody>
                @forelse($feedbacks as $feedback)
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold">{{ $feedback->title }}</div>
                            <div class="small text-muted-reloo">{{ \Illuminate\Support\Str::limit($feedback->description, 70) }}</div>
                        </td>
                        <td><span class="badge rounded-pill text-bg-light border">{{ $feedback->type->label() }}</span></td>
                        <td>{{ $feedback->product?->title ?? '—' }}</td>
                        <td><x-status-badge :status="$feedback->status->value" :label="$feedback->status->label()" /></td>
                        <td class="small text-muted-reloo">{{ $feedback->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="pe-4 text-end"><a href="{{ route('feedback.show', $feedback) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-0 border-0"><x-empty-state icon="flag" title="Belum ada laporan atau masukan" description="Laporan dan masukan yang Anda kirim akan tampil di sini." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $feedbacks->links('pagination::bootstrap-5') }}</div>
</main>
@endsection
