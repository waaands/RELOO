@extends('layouts.admin')

@section('title', 'Dashboard Admin — RELOO')
@section('page-heading', 'Dashboard Admin')

@section('content')
<div class="container-fluid px-0">
    <x-admin.page-header
        eyebrow="Ringkasan operasional"
        title="Dashboard Admin"
        description="Ringkasan operasional marketplace RELOO."
    >
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Kelola User</a>
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-primary btn-sm">Moderasi Produk</a>
            <a href="{{ route('admin.feedback.index') }}" class="btn btn-primary btn-sm">Tinjau Laporan</a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- 4 Kartu Statistik Utama --}}
    <section class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3 reloo-stagger-grid" aria-label="Statistik utama marketplace">
        @php
            $primaryStats = [
                ['label' => 'Total Pengguna', 'value' => $stats['users'], 'desc' => 'Akun mahasiswa aktif', 'icon' => 'user-round', 'tone' => 'primary'],
                ['label' => 'Produk Aktif', 'value' => $stats['activeProducts'], 'desc' => 'Tersedia di katalog publik', 'icon' => 'package', 'tone' => 'success'],
                ['label' => 'Total Transaksi', 'value' => $stats['transactions'], 'desc' => 'Seluruh pesanan COD', 'icon' => 'shopping-cart', 'tone' => 'info'],
                ['label' => 'Laporan Menunggu', 'value' => $stats['pendingReports'], 'desc' => 'Perlu tindak lanjut Admin', 'icon' => 'flag', 'tone' => 'warning'],
            ];
        @endphp

        @foreach ($primaryStats as $card)
            <div class="col">
                <x-stat-card
                    :label="$card['label']"
                    :value="number_format($card['value'])"
                    :hint="$card['desc']"
                    :icon="$card['icon']"
                    :tone="$card['tone']"
                />
            </div>
        @endforeach
    </section>

    {{-- 3 Kartu Statistik Tambahan --}}
    <section class="row row-cols-1 row-cols-md-3 g-3 mb-4" aria-label="Ringkasan tambahan">
        @foreach ([
            ['Transaksi Selesai', $stats['completedTransactions'], '#16A34A', 'rgba(22, 163, 74, 0.10)'],
            ['Transaksi Dibatalkan', $stats['cancelledTransactions'], '#DC3545', 'rgba(220, 53, 69, 0.10)'],
            ['Total Kategori', $stats['categories'], '#2563EB', 'rgba(37, 99, 235, 0.10)'],
        ] as [$label, $value, $textColor, $pillBg])
            <div class="col">
                <div class="admin-mini-stat d-flex align-items-center justify-content-between gap-3">
                    <span class="small fw-semibold text-muted-reloo">{{ $label }}</span>
                    <span class="px-3 py-1 rounded-pill fw-bold" style="background: {{ $pillBg }}; color: {{ $textColor }}; font-variant-numeric: tabular-nums;">
                        {{ number_format($value) }}
                    </span>
                </div>
            </div>
        @endforeach
    </section>

    {{-- Area Analitik: 2 Grafik 6 Bulan Terakhir --}}
    <section class="row g-3 g-xl-4 mb-4" aria-label="Analitik 6 bulan terakhir">
        @php
            $charts = [
                [
                    'id' => 'orders-chart',
                    'title' => 'Grafik transaksi — 6 bulan terakhir',
                    'subtitle' => 'Volume pesanan COD yang dibuat tiap bulan.',
                    'values' => $chart['orders'] ?? [],
                    'color' => '#2563EB',
                    'gradStart' => 'rgba(37, 99, 235, 0.22)',
                    'gradEnd' => 'rgba(37, 99, 235, 0.01)',
                    'unit' => 'transaksi',
                ],
                [
                    'id' => 'products-chart',
                    'title' => 'Grafik produk — 6 bulan terakhir',
                    'subtitle' => 'Pertumbuhan postingan produk mahasiswa tiap bulan.',
                    'values' => $chart['products'] ?? [],
                    'color' => '#1D4ED8',
                    'gradStart' => 'rgba(29, 78, 216, 0.18)',
                    'gradEnd' => 'rgba(29, 78, 216, 0.01)',
                    'unit' => 'produk',
                ],
            ];
            $labels = $chart['labels'] ?? [];
        @endphp

        @foreach ($charts as $c)
            @php
                $values = $c['values'];
                $totalSum = (int) collect($values)->sum();
                $max = max(1, (int) collect($values)->max());
                $mid = (int) ceil($max / 2);
                $count = count($values);
                $width = 560;
                $height = 225;
                $padLeft = 36;
                $padRight = 18;
                $padTop = 20;
                $padBottom = 16;
                $plotW = $width - $padLeft - $padRight;
                $plotH = $height - $padTop - $padBottom;
                $points = [];
                foreach ($values as $idx => $val) {
                    $x = $count > 1 ? $padLeft + ($idx * ($plotW / ($count - 1))) : $padLeft + ($plotW / 2);
                    $y = $padTop + $plotH - (($val / $max) * $plotH);
                    $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'val' => $val, 'label' => $labels[$idx] ?? ''];
                }

                // Smooth cubic Bezier path
                $linePath = '';
                $areaPath = '';
                if (count($points) > 0) {
                    $linePath = 'M '.$points[0]['x'].' '.$points[0]['y'];
                    for ($i = 1; $i < count($points); $i++) {
                        $prev = $points[$i - 1];
                        $curr = $points[$i];
                        $cx = round(($prev['x'] + $curr['x']) / 2, 1);
                        $linePath .= ' C '.$cx.' '.$prev['y'].', '.$cx.' '.$curr['y'].', '.$curr['x'].' '.$curr['y'];
                    }
                    $baseline = $padTop + $plotH;
                    $areaPath = $linePath.' L '.$points[count($points) - 1]['x'].' '.$baseline.' L '.$points[0]['x'].' '.$baseline.' Z';
                }
            @endphp
            <div class="col-12 col-xl-6">
                <article class="admin-panel-card h-100 d-flex flex-column">
                    <div class="admin-panel-header d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h2 class="h6 fw-bold mb-1">{{ $c['title'] }}</h2>
                            <p class="small text-muted-reloo mb-0">{{ $c['subtitle'] }}</p>
                        </div>
                        <span class="badge rounded-pill border fw-semibold" style="background: #EAF3EE; color: #245741; border-color: #C9E1D2 !important;">
                            Total: {{ number_format($totalSum) }}
                        </span>
                    </div>
                    <div class="p-4 pt-3 flex-grow-1 d-flex flex-column justify-content-center">
                        @if ($totalSum === 0)
                            <div class="text-center text-muted-reloo py-5 small border rounded-3 bg-light">
                                Belum ada data {{ $c['unit'] }} tercatat dalam 6 bulan terakhir.
                            </div>
                        @else
                            <div class="admin-chart-wrap" data-chart-container>
                                <div class="admin-chart-tooltip" data-chart-tooltip></div>
                                <svg viewBox="0 0 {{ $width }} {{ $height }}" class="w-100" style="height: 230px; overflow: visible;" role="img" aria-label="{{ $c['title'] }}">
                                    <defs>
                                        <linearGradient id="grad-{{ $c['id'] }}" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="{{ $c['gradStart'] }}" />
                                            <stop offset="100%" stop-color="{{ $c['gradEnd'] }}" />
                                        </linearGradient>
                                    </defs>
                                    @foreach ([[$padTop, $max], [$padTop + ($plotH / 2), $mid], [$padTop + $plotH, 0]] as [$gy, $tick])
                                        <line x1="{{ $padLeft }}" y1="{{ $gy }}" x2="{{ $width - $padRight }}" y2="{{ $gy }}" stroke="#E2E8F0" stroke-dasharray="4 4" stroke-width="1" />
                                        <text x="{{ $padLeft - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" fill="#94A3B8" font-size="11">{{ $tick }}</text>
                                    @endforeach

                                    @if ($areaPath !== '')
                                        <path d="{{ $areaPath }}" fill="url(#grad-{{ $c['id'] }})" />
                                    @endif
                                    @if ($linePath !== '')
                                        <path d="{{ $linePath }}" fill="none" stroke="{{ $c['color'] }}" stroke-width="2.75" stroke-linecap="round" />
                                    @endif
                                    @foreach ($points as $p)
                                        <circle
                                            cx="{{ $p['x'] }}"
                                            cy="{{ $p['y'] }}"
                                            r="5"
                                            fill="#FFFFFF"
                                            stroke="{{ $c['color'] }}"
                                            stroke-width="2.5"
                                            style="cursor: pointer;"
                                            data-chart-dot
                                            data-label="{{ $p['label'] }}"
                                            data-value="{{ number_format($p['val']) }} {{ $c['unit'] }}"
                                        >
                                            <title>{{ $p['label'] }}: {{ number_format($p['val']) }} {{ $c['unit'] }}</title>
                                        </circle>
                                    @endforeach
                                </svg>
                                <div class="d-flex justify-content-between small text-muted-reloo mt-2" style="padding-left: {{ $padLeft }}px; padding-right: {{ $padRight }}px;">
                                    @foreach ($labels as $lbl)
                                        <span style="font-size: 0.75rem;">{{ $lbl }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </article>
            </div>
        @endforeach
    </section>

    {{-- Panel Aktivitas: Laporan Terbaru & Aktivitas Admin Terbaru --}}
    <section class="row g-3 g-xl-4 mb-4" aria-label="Laporan dan aktivitas terbaru">
        <div class="col-12 col-xl-6">
            <article class="admin-panel-card h-100 d-flex flex-column">
                <div class="admin-panel-header d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Laporan terbaru</h2>
                        <p class="small text-muted-reloo mb-0">Laporan produk, saran, kritik, dan bug.</p>
                    </div>
                    <a href="{{ route('admin.feedback.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="flex-grow-1">
                    @forelse ($recentFeedbacks as $feedback)
                        <div class="admin-report-item d-flex justify-content-between align-items-start gap-3">
                            <div class="min-w-0 flex-grow-1">
                                <a href="{{ route('admin.feedback.show', $feedback) }}" class="fw-semibold text-decoration-none text-dark d-block text-truncate">
                                    {{ $feedback->title }}
                                </a>
                                <div class="d-flex flex-wrap align-items-center gap-2 small text-muted-reloo mt-1">
                                    <span>{{ $feedback->user?->name ?? 'Akun Tidak Ditemukan' }}</span>
                                    <span>·</span>
                                    <span class="badge rounded-pill text-bg-light border fw-normal">{{ $feedback->type->label() }}</span>
                                    <span>·</span>
                                    <time>{{ $feedback->created_at?->format('d/m/Y H:i') }}</time>
                                </div>
                            </div>
                            <div class="d-flex flex-column align-items-end gap-2 flex-shrink-0">
                                <x-status-badge :status="$feedback->status->value" :label="$feedback->status->label()" />
                                <a href="{{ route('admin.feedback.show', $feedback) }}" class="small fw-semibold text-decoration-none text-primary">Detail →</a>
                            </div>
                        </div>
                    @empty
                        <div class="p-5 text-center text-muted-reloo small">Belum ada laporan atau masukan.</div>
                    @endforelse
                </div>
            </article>
        </div>

        <div class="col-12 col-xl-6">
            <article class="admin-panel-card h-100 d-flex flex-column">
                <div class="admin-panel-header d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Riwayat aktivitas terbaru</h2>
                        <p class="small text-muted-reloo mb-0">Jejak audit tindakan administrasi.</p>
                    </div>
                    <a href="{{ route('admin.activity.index') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                </div>
                <div class="flex-grow-1">
                    @forelse ($recentActivities as $activity)
                        @php
                            $prefix = strtok($activity->action, '.');
                            [$iconBg, $iconColor, $iconSvg] = match ($prefix) {
                                'product' => ['#EAF3EE', '#2D6A4F', '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/>'],
                                'user' => ['#FEF2F2', '#DC2626', '<circle cx="12" cy="8" r="3.5" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="M5 20c.5-3.2 3.2-5 7-5s6.5 1.8 7 5"/>'],
                                'feedback', 'appeal' => ['#FFF7E6', '#B7791F', '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 21V4m0 0h11l-1.5 4L16 12H5"/>'],
                                default => ['#F1F5F9', '#526174', '<circle cx="12" cy="12" r="8.5" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="M12 7.5V12l3 2"/>'],
                            };
                        @endphp
                        <div class="admin-feed-item">
                            <span class="admin-feed-icon" style="background: {{ $iconBg }}; color: {{ $iconColor }};">
                                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    {!! $iconSvg !!}
                                </svg>
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="fw-semibold small text-dark">{{ ucfirst(str_replace(['.', '_'], [' — ', ' '], $activity->action)) }}</span>
                                    <time class="small text-muted-reloo text-nowrap">{{ $activity->created_at->format('d/m/Y H:i') }}</time>
                                </div>
                                <div class="small text-dark mt-1 text-truncate">{{ $activity->targetLabelForDisplay() }}</div>
                                <div class="small text-muted-reloo mt-1">Oleh: {{ $activity->actorNameForDisplay() }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="p-5 text-center text-muted-reloo small">Belum ada aktivitas tercatat.</div>
                    @endforelse
                </div>
            </article>
        </div>
    </section>

    {{-- Tabel Transaksi Terbaru (Read-only) --}}
    <section aria-label="Transaksi terbaru">
        <article class="admin-panel-card">
            <div class="admin-panel-header d-flex justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-1">Transaksi Terbaru</h2>
                    <p class="small text-muted-reloo mb-0">Pemantauan pesanan COD terbaru (read-only).</p>
                </div>
                <a href="{{ route('admin.transactions.index') }}" class="btn btn-sm btn-outline-primary">Semua Transaksi</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nomor Transaksi</th>
                            <th>Pembeli</th>
                            <th>Penjual</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td class="fw-semibold text-nowrap text-dark">{{ $order->order_number }}</td>
                                <td>{{ $order->buyer?->is_active ? $order->buyer->name : 'Akun Tidak Ditemukan' }}</td>
                                <td>{{ $order->seller?->is_active ? $order->seller->name : 'Akun Tidak Ditemukan' }}</td>
                                <td class="fw-semibold text-nowrap">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                                <td class="small text-muted-reloo text-nowrap">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.transactions.show', $order) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-0 border-0"><x-empty-state icon="shopping-cart" title="Belum ada transaksi" description="Transaksi COD terbaru akan tampil di sini." /></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-chart-container]').forEach((container) => {
        const tooltip = container.querySelector('[data-chart-tooltip]');
        if (!tooltip) return;

        container.querySelectorAll('[data-chart-dot]').forEach((dot) => {
            dot.addEventListener('mouseenter', () => {
                const rect = dot.getBoundingClientRect();
                const parentRect = container.getBoundingClientRect();
                tooltip.textContent = `${dot.dataset.label} • ${dot.dataset.value}`;
                tooltip.style.left = `${rect.left - parentRect.left + (rect.width / 2)}px`;
                tooltip.style.top = `${rect.top - parentRect.top}px`;
                tooltip.classList.add('is-visible');
            });

            dot.addEventListener('mouseleave', () => {
                tooltip.classList.remove('is-visible');
            });
        });
    });
});
</script>
@endsection
