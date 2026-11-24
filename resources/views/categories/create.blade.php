@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <x-page-header title="Tambah Kategori" subtitle="Buat klasifikasi baru untuk mengelompokkan koleksi perpustakaan.">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.categories.index') }}" class="breadcrumb-link">Kategori</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Tambah</span>
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="app-card p-5 sm:p-6">
            @csrf

            <div>
                <label for="name" class="label">Nama Kategori <span class="text-danger">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="100" class="input @error('name') input-error @enderror" placeholder="Contoh: Sejarah Nusantara">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4">
                <label for="description" class="label">Deskripsi</label>
                <textarea id="description" name="description" rows="4" maxlength="1000" class="input @error('description') input-error @enderror" placeholder="Jelaskan cakupan kategori ini...">{{ old('description') }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
                <p class="hint">Slug akan dibuat otomatis dari nama kategori.</p>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
                <a href="{{ route('admin.categories.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="h-4 w-4" /> Simpan Kategori
                </button>
            </div>
        </form>
    </div>
@endsection
