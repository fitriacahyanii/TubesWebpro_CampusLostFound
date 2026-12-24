@extends('layouts.app')
@section('title', 'Beranda')
@section('hero')
<section class="bg-navy bg-[linear-gradient(160deg,#2f5578,#1b3a5c_55%,#0f2238),repeating-linear-gradient(100deg,transparent_0_46px,rgba(255,255,255,.07)_46px_48px)] bg-blend-screen px-6 py-24 text-center text-white sm:py-36">
    <h1 class="text-4xl sm:text-6xl">Yang hilang, bisa kembali.</h1>
    <p class="mx-auto mt-6 max-w-2xl sm:text-xl">Campus Lost &amp; Found menghubungkan pemilik dan penemu barang di lingkungan kampus.</p>
    <a href="{{ auth()->check() ? route('laporan.create') : route('register') }}" class="mt-10 inline-block rounded-full bg-brand px-10 py-4 font-bold shadow-xl transition hover:scale-105">{{ auth()->check() ? 'Buat laporan' : 'Ayo bergabung' }} →</a>
</section>
@endsection

@section('content')
@php $terbaru = \App\Models\Item::publik()->latest('tanggal')->limit(6)->get(); @endphp
<section id="cara" class="scroll-mt-28 text-center">
    <h2 class="text-2xl">Tiga langkah sederhana</h2>
    <div class="mt-8 grid gap-6 text-left sm:grid-cols-3">
        @foreach ([['file', 'Laporkan', 'Isi detail barang, lokasi, tanggal, dan foto.'], ['search', 'Temukan', 'Saring katalog menurut nama, kategori, dan lokasi.'], ['lock', 'Klaim dengan aman', 'Kirim bukti kepemilikan untuk diperiksa admin.']] as [$ikon, $judul, $isi])
            <div class="group panel relative transition hover:-translate-y-1 hover:border-brand hover:shadow-lg">
                <span class="absolute -left-3 -top-3 grid size-10 place-items-center rounded-full bg-brand font-bold text-white">{{ $loop->iteration }}</span>
                <span class="grid size-14 place-items-center rounded-xl bg-neutral-100 text-neutral-400 transition group-hover:bg-blue-100 group-hover:text-brand"><x-icon :name="$ikon" class="size-6" /></span>
                <h3 class="mt-5 text-lg">{{ $judul }}</h3>
                <p class="mt-2 text-sm text-neutral-500">{{ $isi }}</p>
            </div>
        @endforeach
    </div>
</section>

@php $fitur = [
    ['file', 'Buat Laporan', 'Laporkan barang hilang atau temuan. Laporan diperiksa admin sebelum tampil.', ['Foto opsional', 'Ciri rahasia tetap tertutup', 'Status bisa dipantau'], route('laporan.create')],
    ['search', 'Cari Laporan', 'Pilih kategori sesuai kebutuhan supaya hasilnya rapi dan mudah dibaca.', ['Kategori teratur', 'Pencarian cepat', 'Hanya laporan terverifikasi'], route('katalog')],
    ['bell', 'Notifikasi', 'Dapatkan kabar saat laporan atau klaimmu diproses.', ['Laporan diverifikasi', 'Klaim disetujui atau ditolak', 'Barang dikembalikan'], route('notifikasi.index')],
]; @endphp
<section id="fitur" class="scroll-mt-28 mt-16">
    <div role="tablist" aria-label="Fitur" class="flex flex-wrap justify-center gap-2">
        @foreach ($fitur as [$ikon, $judul])
            <button type="button" role="tab" id="tab-{{ $loop->index }}" aria-controls="fitur-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    class="cursor-pointer rounded-xl px-5 py-2.5 text-sm font-bold hover:bg-blue-100 aria-selected:bg-brand aria-selected:text-white">{{ $judul }}</button>
        @endforeach
    </div>
    @foreach ($fitur as [$ikon, $judul, $isi, $poin, $url])
        <div role="tabpanel" id="fitur-{{ $loop->index }}" aria-labelledby="tab-{{ $loop->index }}" class="mt-8 grid items-center gap-8 md:grid-cols-2" @if (! $loop->first) hidden @endif>
            <div class="rounded-3xl bg-brand p-5 shadow-xl">
                <div class="grid min-h-72 place-content-center gap-3 rounded-2xl bg-white/15 p-6">
                    @foreach ($poin as $p)
                        <div class="flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-bold shadow-lg">
                            <span class="grid size-10 place-items-center rounded-full bg-blue-100 text-brand"><x-icon :name="$ikon" /></span>{{ $p }}
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="panel shadow-xl">
                <span class="grid size-14 place-items-center rounded-xl bg-brand text-white"><x-icon :name="$ikon" class="size-7" /></span>
                <h3 class="mt-6 text-2xl">{{ $judul }}</h3>
                <p class="mt-3 text-neutral-500">{{ $isi }}</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($poin as $p)
                        <li class="flex items-center gap-2"><x-icon name="check" class="size-4 text-brand" />{{ $p }}</li>
                    @endforeach
                </ul>
                <a href="{{ $url }}" class="btn-primary mt-6">Buka</a>
            </div>
        </div>
    @endforeach
</section>
<script>
    document.querySelectorAll('[role=tab]').forEach((tab) => tab.addEventListener('click', () => {
        document.querySelectorAll('[role=tab]').forEach((t) => t.setAttribute('aria-selected', t === tab));
        document.querySelectorAll('[role=tabpanel]').forEach((p) => { p.hidden = p.id !== tab.getAttribute('aria-controls'); });
    }));
</script>

<section class="mt-14 text-center">
    <h2 class="text-2xl">Laporan terbaru</h2>
    <div class="mt-4 flex flex-wrap justify-center gap-2">
        <a href="{{ route('katalog') }}" class="rounded-full bg-brand px-4 py-1.5 text-sm font-semibold text-white">Semua</a>
        @foreach (\App\Models\Item::KATEGORI as $k)
            <a href="{{ route('katalog', ['kategori' => $k]) }}" class="rounded-full border border-neutral-200 bg-white px-4 py-1.5 text-sm font-semibold hover:border-brand">{{ $k }}</a>
        @endforeach
    </div>
    <div class="mt-6 grid gap-4 text-left sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($terbaru as $b)
            <a href="{{ route('katalog.show', $b) }}" class="panel hover:border-brand">
                <span class="text-xs font-bold uppercase text-brand">{{ $b->jenis }}</span>
                <p class="mt-1 font-bold">{{ $b->nama }}</p>
                <p class="mt-1 text-xs text-neutral-500">{{ $b->lokasi }} · {{ $b->tanggal_label }}</p>
            </a>
        @empty
            <p class="col-span-full text-center text-sm">Belum ada laporan terverifikasi.</p>
        @endforelse
    </div>
</section>

<section id="tentang" class="mt-20 scroll-mt-28 grid items-center gap-10 md:grid-cols-2">
    <div class="grid min-h-64 place-items-center rounded-3xl bg-blue-50 shadow-xl shadow-blue-200">
        <x-icon name="search" class="size-28 text-brand" />
    </div>
    <div>
        <h2 class="text-3xl sm:text-4xl">Mengapa <span class="text-brand">Lost &amp; Found</span>?</h2>
        <div class="mt-3 flex gap-3"><span class="h-1.5 w-20 rounded-full bg-brand"></span><span class="h-1.5 w-10 rounded-full bg-brand"></span></div>
        <p class="mt-5 text-neutral-600">Campus Lost &amp; Found adalah sistem informasi berbasis web untuk melaporkan dan melacak barang hilang maupun ditemukan di kampus. Setiap laporan dan klaim diverifikasi admin, sehingga pengembalian lebih aman, transparan, dan efisien.</p>
    </div>
</section>

<section id="bantuan" class="mt-20 scroll-mt-28">
    <h2 class="text-center text-2xl">Bantuan</h2>
    <div class="mx-auto mt-6 max-w-2xl space-y-3">
        @foreach (['Bagaimana cara melapor?' => 'Masuk ke akunmu, buka Laporan Barang, isi formulir, lalu tunggu verifikasi admin.', 'Bagaimana cara mengklaim barang?' => 'Buka detail barang temuan di katalog, pilih klaim, lalu kirim ciri khusus dan foto bukti.', 'Lupa password?' => 'Gunakan tautan Lupa password di halaman Login.'] as $tanya => $jawab)
            <details class="panel"><summary class="cursor-pointer font-bold">{{ $tanya }}</summary><p class="mt-2 text-sm text-neutral-600">{{ $jawab }}</p></details>
        @endforeach
    </div>
</section>
@endsection
