@extends('layouts.admin')
@section('title', 'Tambah Lokasi — RELOO')
@section('page-heading', 'Tambah Lokasi')
@section('content')<div class="container-fluid px-0"><div class="row justify-content-center"><div class="col-xl-8"><x-admin.page-header title="Tambah Lokasi" /><form method="POST" action="{{ route('admin.meeting-points.store') }}" class="card admin-table-card p-4 p-lg-5">@csrf @include('admin.meeting-points._form', ['meetingPoint' => null])<div class="d-flex justify-content-end gap-2"><a href="{{ route('admin.meeting-points.index') }}" class="btn btn-light">Batal</a><button class="btn btn-primary" type="submit">Simpan Lokasi</button></div></form></div></div></div>@endsection
