@extends('layouts.app')

@section('title', 'Masuk — RELOO')

@section('content')
<main class="container auth-page d-flex align-items-center py-5">
    <div class="row justify-content-center w-100">
        <div class="col-xl-10">
            <div class="card auth-card reloo-auth-card overflow-hidden">
                <div class="row g-0">
                    <div class="col-lg-5 p-4 p-md-5 reloo-auth-aside d-flex flex-column justify-content-between">
                        <div>
                            <div class="brand-mark mb-4">R</div>
                            <p class="text-uppercase small fw-bold mb-2" style="color: #245640; letter-spacing: .04em;">Selamat datang kembali</p>
                            <p class="display-6 fw-bold mb-0" style="color: #1F2937;">Temukan barang yang masih punya cerita.</p>
                        </div>
                        <p class="mb-0 small" style="color: #245640;">Masuk untuk melanjutkan aktivitas jual beli preloved aman di komunitas PCR.</p>
                    </div>
                    <div class="col-lg-7 p-4 p-md-5">
                        <x-page-header
                            class="mb-4"
                            title="Masuk ke RELOO"
                            description="Gunakan email mahasiswa PCR yang terdaftar."
                        />

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email mahasiswa</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@mahasiswa.pcr.ac.id" autocomplete="username" required autofocus>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <div class="reloo-password-wrap">
                                    <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                                    <button type="button" class="reloo-password-toggle" data-reloo-password-toggle aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">Lihat</button>
                                </div>
                                @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-check mb-4">
                                <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
                                <label for="remember" class="form-check-label text-muted-reloo">Ingat saya di perangkat ini</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Masuk</button>
                        </form>
                        <p class="text-center text-muted-reloo mt-4 mb-0">Belum punya akun? <a class="fw-semibold text-decoration-none hover-underline-slide" href="{{ route('register') }}">Daftar sekarang</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
