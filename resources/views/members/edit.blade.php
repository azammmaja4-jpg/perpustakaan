@extends('layouts.app')

@section('title', 'Edit Anggota')

@section('content')
    <x-page-header title="Edit Anggota" :subtitle="$member->name">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.members.index') }}" class="breadcrumb-link">Anggota</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('admin.members.show', $member) }}" class="breadcrumb-link">{{ $member->username }}</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Edit</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.members.show', $member) }}" class="btn-ghost">
                <x-icon name="eye" class="h-4 w-4" /> Lihat Profil
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('admin.members.update', $member) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('members._form')
    </form>
@endsection
