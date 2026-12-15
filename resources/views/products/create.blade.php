@extends('layouts.app')
@section('title', 'Pasang Produk — RELOO')
@section('content')
<main class="container reloo-form-page py-4">
    <a href="{{ route('my-products.index') }}" class="reloo-back-link hover-underline-slide">&larr; Produk saya</a>
    <header class="reloo-form-page-header"><span>AREA PENJUAL · POSTINGAN BARU</span><h1>Pasang produk preloved</h1><p>Lengkapi informasi produk agar mudah ditemukan dan dipercaya pembeli.</p></header>
    <div class="reloo-form-workbench">
        <form method="POST" action="{{ route('my-products.store') }}" enctype="multipart/form-data" class="reloo-product-form reloo-form-main" data-reloo-product-form>
            @csrf
            @include('products._form', ['product' => null, 'categories' => $categories, 'conditions' => \App\Enums\ProductCondition::cases()])
            <div class="reloo-form-submit"><a href="{{ route('my-products.index') }}" class="btn reloo-btn-secondary">Batal</a><button class="btn reloo-btn-primary" type="submit">Tayangkan Barang</button></div>
        </form>
        @include('products._live-preview', ['product' => null])
    </div>
</main>
@endsection
