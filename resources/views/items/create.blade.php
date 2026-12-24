@extends('layouts.app')
@section('title', 'Laporan Barang')
@section('content')
<x-page-title title="Ceritakan barangmu. Kami bantu sisanya." subtitle="Isi informasi yang kamu ingat agar proses pencarian dan verifikasi lebih mudah." />

@php $item ??= null; @endphp
<div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_17rem]">
<form method="POST" action="{{ $item ? route('laporan.update', $item) : route('laporan.store') }}" enctype="multipart/form-data" class="panel grid gap-4 sm:grid-cols-2">
    @csrf
    @if ($item) @method('PUT') @endif
    <h2 class="text-lg sm:col-span-2">Informasi barang</h2>
    @foreach (['hilang' => 'Barang hilang', 'ditemukan' => 'Barang ditemukan'] as $v => $t)
        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-transparent bg-field px-4 py-3 text-sm font-bold has-[:checked]:border-brand has-[:checked]:bg-blue-50">
            <input type="radio" name="jenis" value="{{ $v }}" required @checked(old('jenis', $item?->jenis) === $v)> {{ $t }}
        </label>
    @endforeach
    @error('jenis')<p class="text-xs font-semibold text-red-600 sm:col-span-2">{{ $message }}</p>@enderror
    <x-field label="Nama Barang" name="nama" :value="$item?->nama" placeholder="contoh: Dompet hitam" />
    <x-select label="Kategori Barang" name="kategori" :selected="$item?->kategori" placeholder="Pilih Kategori" :options="['Elektronik','Dokumen atau Kartu','Aksesoris','Barang Pribadi','Lainnya']" required />
    <x-field label="Tanggal Kejadian" name="tanggal" :value="$item?->tanggal?->toDateString()" type="date" max="{{ now()->toDateString() }}" />
    <x-field label="Lokasi Kejadian" name="lokasi" :value="$item?->lokasi" placeholder="contoh : perpustakaan kampus" />
    <div class="sm:col-span-2">
        <label for="deskripsi" class="mb-1 block font-display text-sm font-bold">Deskripsi Barang</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" class="input" placeholder="Deskripsi umum untuk katalog">{{ old('deskripsi', $item?->deskripsi) }}</textarea>
        @error('deskripsi')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="rounded-lg border border-dashed border-brand/40 bg-blue-50 p-3 sm:col-span-2">
        <label for="foto" class="mb-1 block font-display text-sm font-bold">Foto Barang (Opsional)</label>
        <input id="foto" name="foto" type="file" accept="image/*" class="input file:mr-3 file:rounded file:border file:border-neutral-400 file:bg-neutral-200 file:px-3 file:py-1 file:text-xs">
        @error('foto')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="ciri_rahasia" class="mb-1 block font-display text-sm font-bold">Ciri Rahasia (Hanya Untuk Admin)</label>
        <input id="ciri_rahasia" name="ciri_rahasia" class="input" placeholder="Contoh: isi dompet/tanda khusus" value="{{ old('ciri_rahasia', $item?->ciri_rahasia) }}">
        <p class="mt-1 text-xs">Tidak ditampilkan di katalog. Dipakai admin untuk mencocokkan bukti klaim.</p>
    </div>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
    <button class="btn-primary flex-1">{{ $item ? 'Simpan Perubahan' : 'Kirim Laporan' }}</button>
    <a href="{{ route('dashboard') }}" class="btn-muted flex-1">Batal</a>
    </div>
</form>

<aside class="space-y-4">
    <div class="rounded-2xl bg-blue-50 p-5 text-sm">
        <x-icon name="lock" class="mb-2 size-5 text-brand" />
        <p class="font-bold">Ciri rahasia tetap aman.</p>
        <p class="mt-1">Detail ini hanya terlihat oleh admin untuk memverifikasi kepemilikan.</p>
    </div>
    <div class="panel text-sm">
        <p class="font-bold">Laporan yang membantu</p>
        <ol class="mt-2 list-decimal space-y-1 pl-4">
            <li>Gunakan nama yang jelas.</li>
            <li>Tulis lokasi sedetail mungkin.</li>
            <li>Tambahkan foto bila ada.</li>
        </ol>
        <p class="mt-3 text-brand">Admin memeriksa laporan sebelum tampil di katalog.</p>
    </div>
</aside>
</div>
@endsection
