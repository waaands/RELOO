@extends('layouts.admin')

@section('title', 'Ubah Kategori — RELOO')
@section('page-heading', 'Ubah Kategori')

@section('content')
<div class="container-fluid px-0"><div class="row justify-content-center"><div class="col-xl-8"><x-admin.page-header title="Ubah Kategori" :description="$category->products_count.' produk menggunakan kategori ini.'" /><form method="POST" action="{{ route('admin.categories.update', $category) }}" class="card admin-table-card p-4 p-lg-5">@csrf @method('PUT') @include('admin.categories._form', ['category' => $category])<div class="d-flex justify-content-end gap-2"><a href="{{ route('admin.categories.index') }}" class="btn btn-light">Batal</a><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div></form></div></div></div>
@endsection
