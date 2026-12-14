@extends('layouts.app')

@section('title', 'Profil Saya — RELOO')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="mb-4">
                <a href="{{ route('profile.show') }}" class="reloo-link text-decoration-none d-inline-block mb-3">← Kembali ke Profil Saya</a>
                <x-page-header
                    eyebrow="Akun"
                    title="Edit Profil"
                    description="Perbarui nama, foto profil, dan keamanan akun Anda."
                />
            </div>

            <div class="card profile-hero reloo-card p-4 p-md-5 mb-4">
                <div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-center gap-4">
                    <div class="profile-avatar-wrap">@include('components.user-avatar', ['user' => $user, 'size' => 'lg'])</div>
                    <div class="text-center text-sm-start">
                        <h2 class="h4 fw-bold mb-1">{{ $user->name }}</h2>
                        <span class="badge rounded-pill text-bg-light border">{{ $user->roleLabel() }}</span>
                    </div>
                </div>
            </div>

            <div class="card surface-card p-4 p-md-5">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label for="avatar" class="form-label fw-semibold">Foto profil</label>
                        <input id="avatar" name="avatar" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control @error('avatar') is-invalid @enderror">
                        <div class="form-text">JPG, PNG, atau WebP. Ukuran maksimal 2 MB.</div>
                        @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($user->avatar_path)
                            <div class="form-check mt-2">
                                <input id="remove_avatar" name="remove_avatar" type="checkbox" value="1" class="form-check-input">
                                <label for="remove_avatar" class="form-check-label text-muted-reloo">Hapus foto profil saat ini</label>
                            </div>
                        @endif
                    </div>

                    <hr class="my-4">

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email kampus</label>
                        <input id="email" type="email" value="{{ $user->email }}" class="form-control" readonly aria-readonly="true">
                        <div class="form-text">Email kampus tidak dapat diubah.</div>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">Nomor HP <span class="text-muted fw-normal">(opsional)</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="bio" class="form-label fw-semibold">Tentang saya <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea id="bio" name="bio" rows="3" class="form-control @error('bio') is-invalid @enderror">{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">Simpan perubahan</button>
                    </div>
                </form>
            </div>

            <div class="card surface-card p-4 p-md-5 mt-4">
                <h2 class="h4 fw-bold mb-1">Ubah Password</h2>
                <p class="text-muted-reloo mb-4">Masukkan password lama untuk memastikan perubahan dilakukan oleh pemilik akun.</p>

                <form method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-semibold">Password lama</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password baru</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" required>
                        <div class="form-text">Minimal 8 karakter.</div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control" required>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">Perbarui password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
