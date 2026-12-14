@extends('layouts.admin')

@section('title', 'Ubah User — RELOO')
@section('page-heading', 'Ubah Informasi User')

@section('content')
<div class="container-fluid px-0"><div class="row justify-content-center"><div class="col-xl-8">
    <x-admin.page-header title="Ubah Informasi User" description="Role dan akses akun tidak dapat diubah dari form ini." />
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.users.update', $managedUser) }}" class="card admin-table-card p-4 p-lg-5">@csrf @method('PUT')
        <div class="mb-3"><label for="name" class="form-label fw-semibold">Nama</label><input id="name" name="name" class="form-control" value="{{ old('name', $managedUser->name) }}" required maxlength="255"></div>
        <div class="mb-4"><label for="email" class="form-label fw-semibold">Email mahasiswa</label><input id="email" type="email" class="form-control" value="{{ $managedUser->email }}" readonly aria-describedby="email-help"><div id="email-help" class="form-text">Email, password, role, dan status akun tidak dapat diubah dari Manajemen User.</div></div>
        <button class="btn btn-primary align-self-end" type="submit">Simpan Perubahan</button>
    </form>
</div></div></div>
@endsection
