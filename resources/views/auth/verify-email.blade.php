@extends('layouts.app')

@section('title', 'Verifikasi email — RELOO')

@section('content')
<main class="container py-5">
    <div class="mx-auto card p-4" style="max-width: 560px">
        <h1 class="h3">Verifikasi email kampus</h1>
        <p>Gunakan tautan yang kami kirim ke <strong>{{ auth()->user()->email }}</strong> untuk mengaktifkan transaksi dan penjualan.</p>
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Kirim ulang tautan verifikasi</button>
        </form>
    </div>
</main>
@endsection
