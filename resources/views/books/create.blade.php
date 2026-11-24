@extends('layouts.app')

@section('title', 'Tambah Buku')

@section('content')
    <x-page-header title="Tambah Buku" subtitle="Lengkapi data buku, stok, harga, dan sampul koleksi baru.">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.books.index') }}" class="breadcrumb-link">Manajemen Buku</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Tambah</span>
        </x-slot:breadcrumb>
    </x-page-header>

    <form method="POST" action="{{ route('admin.books.store') }}" enctype="multipart/form-data">
        @csrf
        @include('books._form')
    </form>
@endsection
