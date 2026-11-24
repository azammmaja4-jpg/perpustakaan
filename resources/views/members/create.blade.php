@extends('layouts.app')

@section('title', 'Tambah Anggota')

@section('content')
    <x-page-header title="Tambah Anggota" subtitle="Buat akun anggota baru lengkap dengan role dan status keanggotaan.">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.members.index') }}" class="breadcrumb-link">Anggota</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Tambah</span>
        </x-slot:breadcrumb>
    </x-page-header>

    <form method="POST" action="{{ route('admin.members.store') }}" enctype="multipart/form-data">
        @csrf
        @include('members._form')
    </form>
@endsection
