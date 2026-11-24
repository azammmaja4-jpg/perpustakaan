@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('content')
    <x-page-header title="Edit Kategori" :subtitle="$category->name">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.categories.index') }}" class="breadcrumb-link">Kategori</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Edit</span>
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="app-card p-5 sm:p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="label">Nama Kategori <span class="text-danger">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required maxlength="100" class="input @error('name') input-error @enderror">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4">
                <label for="description" class="label">Deskripsi</label>
                <textarea id="description" name="description" rows="4" maxlength="1000" class="input @error('description') input-error @enderror">{{ old('description', $category->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4 rounded-xl border border-white/5 bg-white/[0.02] p-3.5 text-xs text-muted">
                Kategori ini digunakan oleh <span class="font-semibold text-cream">{{ $category->books()->count() }}</span> buku.
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
                <a href="{{ route('admin.categories.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="h-4 w-4" /> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
