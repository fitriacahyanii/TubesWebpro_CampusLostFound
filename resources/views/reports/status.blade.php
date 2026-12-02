@extends('layouts.app')
@section('title', 'Status Laporan')
@section('content')
<x-page-title title="Status Laporan" subtitle="Pantau laporan dan klaim milikmu" />
<section class="panel mx-auto max-w-3xl">
    <h2 class="mb-4 text-lg">Laporan Saya</h2>
    <ul class="divide-y divide-neutral-200">
        @forelse ($reports as $r)
            <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div>
                    <p class="font-semibold">{{ $r->nama }}</p>
                    <p class="text-xs">{{ $r->tanggal_label }}</p>
                    @if ($r->alasan_penolakan)<p class="mt-1 text-xs text-red-700">Alasan penolakan: {{ $r->alasan_penolakan }}</p>@endif
                </div>
                <div class="flex items-center gap-2">
                    <x-badge :type="$r->jenis" />
                    <x-badge :type="$r->status" />
                </div>
            </li>
        @empty
            <li class="py-8 text-center text-sm">Belum ada laporan. <a href="{{ route('laporan.create') }}" class="font-bold underline">Buat laporan</a></li>
        @endforelse
    </ul>
</section>
@endsection
