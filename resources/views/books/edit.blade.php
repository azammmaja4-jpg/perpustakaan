@extends('layouts.app')

@section('title', 'Edit Buku')

@section('content')
    <x-page-header title="Edit Buku" :subtitle="$book->title">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.books.index') }}" class="breadcrumb-link">Manajemen Buku</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('admin.books.show', $book) }}" class="breadcrumb-link">{{ Str::limit($book->title, 34) }}</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Edit</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('catalog.show', $book) }}" class="btn-ghost">
                <x-icon name="eye" class="h-4 w-4" /> Lihat di Katalog
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('admin.books.update', $book) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('books._form')
    </form>
@endsection
