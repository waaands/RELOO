@extends('layouts.app')

@section('title', 'Daftar — RELOO')

@section('content')
<main class="container auth-page d-flex align-items-center py-5">
    <div class="row justify-content-center w-100">
        <div class="col-xl-10">
            <div class="card auth-card reloo-auth-card overflow-hidden">
                <div class="row g-0">
                    <div class="col-lg-5 p-4 p-md-5 reloo-auth-aside d-flex flex-column justify-content-between">
                        <div>
                            <div class="brand-mark mb-4">R</div>
                            <p class="text-uppercase small fw-bold mb-2" style="color: #245640; letter-spacing: .04em;">Mulai dari kampus</p>
                            <p class="display-6 fw-bold mb-0" style="color: #1F2937;">Beli dan jual preloved dengan lebih dekat.</p>
                        </div>
                        <p class="mb-0 small" style="color: #245640;">Akun RELOO tersedia khusus untuk mahasiswa Politeknik Caltex Riau.</p>
                    </div>
                    <div class="col-lg-7 p-4 p-md-5">
                        <x-page-header
                            class="mb-4"
                            title="Buat akun RELOO"
                            description="Pakai email resmi mahasiswa PCR untuk mendaftar."
                        />

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('register.store') }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold">Nama lengkap</label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" autocomplete="name" required autofocus>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email mahasiswa PCR</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@mahasiswa.pcr.ac.id" autocomplete="username" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="password" class="form-label fw-semibold">Password</label>
                                    <div class="reloo-password-wrap">
                                        <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                                        <button type="button" class="reloo-password-toggle" data-reloo-password-toggle aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">Lihat</button>
                                    </div>
                                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password</label>
                                    <div class="reloo-password-wrap">
                                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                                        <button type="button" class="reloo-password-toggle" data-reloo-password-toggle aria-label="Tampilkan atau sembunyikan konfirmasi password" aria-pressed="false">Lihat</button>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Daftar</button>
                        </form>
                        <p class="text-center text-muted-reloo mt-4 mb-0">Sudah punya akun? <a class="fw-semibold text-decoration-none hover-underline-slide" href="{{ route('login') }}">Masuk</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
