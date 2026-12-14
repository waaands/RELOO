@extends('layouts.app')

@section('title', 'Etalase '.$seller->name.' — RELOO')

@section('content')
@php
    $handle = \Illuminate\Support\Str::of($seller->name)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
@endphp
<main class="container reloo-store-page py-4 py-lg-5">
    <section class="reloo-profile-header surface-card" aria-labelledby="seller-store-title">
        <div class="reloo-profile-avatar">@include('components.user-avatar', ['user' => $seller, 'size' => 'lg'])</div>
        <div class="reloo-profile-main">
            <div class="reloo-profile-heading">
                <div>
                    <span class="reloo-page-eyebrow">ETALASE SELLER</span>
                    <h1 id="seller-store-title">{{ $seller->name }}</h1>
                    <p class="reloo-profile-handle">@ {{ $handle ?: 'seller' }}</p>
                </div>
                @auth
                    @if(auth()->id() === $seller->id)
                        <a href="{{ route('profile.edit') }}" class="btn btn-outline-primary">Edit Profil</a>
                    @endif
                @endauth
            </div>
            @if($seller->bio)
                <p class="reloo-profile-bio">{{ $seller->bio }}</p>
            @else
                <p class="reloo-profile-bio">Seller RELOO · Barang preloved pilihan.</p>
            @endif
            <div class="reloo-profile-metrics">
                <span><strong>{{ number_format($listingCount, 0, ',', '.') }}</strong> listing aktif</span>
                <span><strong>{{ number_format($completedUnits, 0, ',', '.') }}</strong> barang terjual</span>
                <span class="reloo-rating-unavailable"><x-reloo-icon name="star" size="15" /> Rating belum tersedia</span>
            </div>
        </div>
    </section>

    <nav class="reloo-store-tabs" aria-label="Navigasi etalase">
        <span class="reloo-store-tab is-active" aria-current="page">Etalase Barang <span>{{ $products->total() }}</span></span>
    </nav>

    @if($products->isEmpty())
        <x-empty-state icon="package" title="Belum ada barang aktif" description="Seller ini belum memiliki produk yang tersedia di katalog." />
    @else
        <section class="catalog-product-grid reloo-store-grid" aria-label="Produk dari {{ $seller->name }}">
            @foreach($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </section>
        <div class="mt-4">{{ $products->links('pagination::bootstrap-5') }}</div>
    @endif
</main>
@endsection
