@extends('layouts.app')

@section('title', 'Katalog barang kampus — reloo.')

@push('styles')
    @vite('resources/css/reloo-marketplace.css')
@endpush

@section('content')
@php
    $activeCategory = $categories->firstWhere('slug', $filters['category'] ?? '');
@endphp

<main class="reference-marketplace" id="kat">
    <div class="wrap kat reloo-catalog-reference">
        <nav class="crumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> / <span>Katalog</span>
            @if ($activeCategory)
                / <span>{{ $activeCategory->name }}</span>
            @endif
        </nav>

        <div class="sh">
            <div>
                <h1>{{ $activeCategory?->name ?? 'Katalog barang kampus' }}</h1>
                <p class="ksub">Semua barang preloved mahasiswa PCR di satu tempat. Saring berdasarkan kategori, harga, kondisi, dan urutan.</p>
            </div>
            <div class="ks">
                <button class="pill kfb filter-toggle" id="kfb" type="button" data-reference-filter-toggle aria-controls="kside" aria-expanded="false">Filter</button>
                <span id="kcnt">{{ number_format($products->total(), 0, ',', '.') }} barang</span>
            </div>
        </div>

        <div class="kl">
            <form method="GET" action="{{ route('catalog.index') }}" class="kside" id="kside" aria-label="Filter katalog" data-catalog-ajax>
                @if (!empty($filters['q']))
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif
                <div>
                    <h4>Kategori</h4>
                    <select name="category" aria-label="Kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <h4>Kondisi barang</h4>
                    <select name="condition" aria-label="Kondisi barang">
                        <option value="">Semua kondisi</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected(($filters['condition'] ?? '') === $condition->value)>
                                {{ $conditionLabels[$condition->value] ?? $condition->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <h4>Rentang harga</h4>
                    <div class="filter-row">
                        <div class="filter-field">
                            <label for="min-price">Minimum</label>
                            <input id="min-price" type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Rp 0">
                        </div>
                        <div class="filter-field">
                            <label for="max-price">Maksimum</label>
                            <input id="max-price" type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Tanpa batas">
                        </div>
                    </div>
                </div>

                <label class="kopt">
                    <input type="checkbox" name="verified_only" value="1" @checked(!empty($filters['verified_only']))>
                    Hanya penjual aktif
                </label>

                <button class="btn" type="submit">Terapkan Filter</button>
                <a class="btn o" href="{{ route('catalog.index') }}">Reset Filter</a>
            </form>

            <div id="catalog-results" aria-live="polite">
                @include('catalog._results')
            </div>
        </div>
    </div>
</main>
@endsection
