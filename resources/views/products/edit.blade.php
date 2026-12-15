@extends('layouts.app')
@section('title', 'Edit Produk — RELOO')
@section('content')
<main class="container reloo-form-page py-4">
    <a href="{{ route('my-products.index') }}" class="reloo-back-link hover-underline-slide">&larr; Produk saya</a>
    <header class="reloo-form-page-header"><span>AREA PENJUAL · KELOLA POSTINGAN</span><h1>Edit produk</h1><p>Perbarui detail dan foto barang yang sedang Anda jual.</p></header>
    <div class="reloo-form-workbench">
        <form method="POST" action="{{ route('my-products.update', $product) }}" enctype="multipart/form-data" class="reloo-product-form reloo-form-main" data-reloo-product-form>
            @csrf
            @method('PUT')
            @include('products._form', ['product' => $product, 'categories' => $categories, 'conditions' => $conditions])
            <div class="reloo-form-submit"><a href="{{ route('my-products.index') }}" class="btn reloo-btn-secondary">Batal</a><button class="btn reloo-btn-primary" type="submit">Simpan perubahan</button></div>
        </form>
        @include('products._live-preview', ['product' => $product])
    </div>
</main>
@endsection
