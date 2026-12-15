@extends('layouts.app')

@section('title', 'Detail Laporan — RELOO')

@section('content')
<main class="container py-5 feedback-detail-page">
    <a href="{{ route('feedback.index') }}" class="reloo-link small text-decoration-none">← Kembali ke riwayat</a>
    <x-page-header
        class="mt-3"
        :eyebrow="$feedback->type->label()"
        :title="$feedback->title"
        :description="'Dikirim '.$feedback->created_at?->format('d/m/Y H:i')"
    >
        <x-slot:actions>
            <x-status-badge :status="$feedback->status->value" :label="$feedback->status->label()" size="lg" />
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card surface-card reloo-card p-4 mb-4">
                <h2 class="h6 fw-bold">Deskripsi</h2>
                <p class="mb-0" style="white-space: pre-line">{{ $feedback->description }}</p>
            </section>
            @if($feedback->type === \App\Enums\FeedbackType::MessageReport)
                <section class="card surface-card reloo-card p-4 mb-4">
                    <h2 class="h6 fw-bold">Pesan yang Dilaporkan</h2>
                    <div class="small text-muted-reloo mb-2">{{ $feedback->reportedSenderName() }} · {{ $feedback->reported_message_sent_at?->format('d/m/Y H:i') ?? '—' }}</div>
                    <div class="border rounded-3 p-3 bg-light" style="white-space: pre-line">{{ $feedback->reported_message_body ?: '[Tidak ada teks pesan]' }}</div>
                    @if($feedback->reported_message_image_path)<div class="small text-muted-reloo mt-2">Laporan menyertakan lampiran gambar pesan.</div>@endif
                </section>
            @endif
            <section class="card surface-card reloo-card p-4">
                <h2 class="h6 fw-bold mb-3">Riwayat Penanganan</h2>
                @forelse($feedback->handlingLogs as $log)
                    <div class="border-start border-2 ps-3 mb-3">
                        <div class="small text-muted-reloo">{{ $log->created_at?->format('d/m/Y H:i') }} · {{ $log->actor_name }}</div>
                        <div class="fw-semibold">Status: {{ $log->to_status?->label() ?? $log->to_status }}</div>
                        @if($log->response)<div class="mt-1" style="white-space: pre-line">{{ $log->response }}</div>@endif
                    </div>
                @empty
                    <p class="text-muted-reloo mb-0">Belum ada tanggapan Admin.</p>
                @endforelse
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card surface-card reloo-card p-4 mb-3">
                <h2 class="h6 fw-bold">Informasi</h2>
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted-reloo">Jenis</dt><dd class="col-7">{{ $feedback->type->label() }}</dd>
                    <dt class="col-5 text-muted-reloo">Status</dt><dd class="col-7">{{ $feedback->status->label() }}</dd>
                    @if($feedback->category)<dt class="col-5 text-muted-reloo">Kategori</dt><dd class="col-7">{{ $feedback->category }}</dd>@endif
                    @if($feedback->product)<dt class="col-5 text-muted-reloo">Produk</dt><dd class="col-7">{{ $feedback->product->title }}</dd>@endif
                    @if($feedback->handler)<dt class="col-5 text-muted-reloo">Ditangani oleh</dt><dd class="col-7">{{ $feedback->handler->name }}</dd>@endif
                </dl>
            </section>
            @if($feedback->admin_response)
                <section class="card surface-card reloo-card p-4 mb-3">
                    <h2 class="h6 fw-bold">Tanggapan Admin</h2>
                    <p class="mb-0" style="white-space: pre-line">{{ $feedback->admin_response }}</p>
                </section>
            @endif
            @if($feedback->attachments->isNotEmpty())
                <section class="card surface-card reloo-card p-4">
                    <h2 class="h6 fw-bold">Lampiran</h2>
                    <ul class="mb-0 ps-3">
                        @foreach($feedback->attachments as $attachment)
                            <li class="feedback-attachment-item">
                                <a href="{{ route('feedback.attachments.show', [$feedback, $attachment]) }}" target="_blank" rel="noopener">
                                    @if (str_starts_with((string) $attachment->mime_type, 'image/'))
                                        <img class="feedback-attachment-preview" src="{{ route('feedback.attachments.show', [$feedback, $attachment]) }}" alt="{{ $attachment->original_name }}">
                                    @endif
                                    @if (! str_starts_with((string) $attachment->mime_type, 'image/'))
                                        <span>{{ $attachment->original_name }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</main>
@endsection
