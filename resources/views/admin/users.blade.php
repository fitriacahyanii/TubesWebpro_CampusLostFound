@extends('layouts.app')
@section('title', 'Kelola User')
@section('content')
<x-page-title title="Kelola User" subtitle="Tambah, ubah, dan hapus akun" />
@if ($errors->any())
    <p class="mb-4 text-center text-sm font-semibold text-red-700">{{ $errors->first() }}</p>
@endif
<form method="GET" class="mb-4 flex gap-2">
    <input name="cari" value="{{ request('cari') }}" class="input" placeholder="Cari nama, email, atau NIM" aria-label="Cari user">
    <button class="btn-primary">Cari</button>
</form>
<section class="panel space-y-3">
    @foreach ($users->prepend(null) as $u)
        <details class="rounded-lg border border-neutral-200 p-3">
            <summary class="cursor-pointer text-sm font-semibold">{{ $u ? "{$u->name} · {$u->email} · {$u->role}" : '+ Tambah akun' }}</summary>
            <form method="POST" action="{{ $u ? route('admin.users.update', $u) : route('admin.users.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                @csrf
                @if ($u) @method('PUT') @endif
                <input name="name" value="{{ $u?->name }}" class="input" placeholder="Nama" aria-label="Nama" required>
                <input name="nim" value="{{ $u?->nim }}" class="input" placeholder="NIM (wajib untuk mahasiswa)" aria-label="NIM">
                <input name="email" type="email" value="{{ $u?->email }}" class="input" placeholder="Email" aria-label="Email" required>
                <select name="role" class="input" aria-label="Role">
                    <option value="mahasiswa">mahasiswa</option>
                    <option value="admin" @selected($u?->role === 'admin')>admin</option>
                </select>
                <input name="password" type="password" class="input" placeholder="{{ $u ? 'Password baru (opsional)' : 'Password' }}" aria-label="Password" @required(! $u)>
                <button class="btn-primary">Simpan</button>
            </form>
            @if ($u && ! $u->is(auth()->user()))
                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="mt-2" onsubmit="return confirm('Hapus akun ini?')">
                    @csrf @method('DELETE')
                    <button class="btn-danger">Hapus akun</button>
                </form>
            @endif
        </details>
    @endforeach
</section>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
