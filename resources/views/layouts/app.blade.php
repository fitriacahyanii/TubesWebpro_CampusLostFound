<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Barang') — Campus Lost &amp; Found</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=playfair-display:700i,900i|mulish:400,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $role = auth()->user()?->role ?? 'guest';
    $links = match ($role) {
        'mahasiswa' => [
            ['Dashboard', 'dashboard'], ['Laporan Barang', 'laporan.create'], ['Katalog Barang', 'katalog'],
            ['Klaim Barang', 'klaim.index'], ['Status Laporan', 'status.index'], ['Notifikasi', 'notifikasi.index'],
        ],
        'admin' => [['Dashboard', 'admin.dashboard'], ['Kelola User', 'admin.users.index'], ['Katalog Barang', 'katalog']],
        default => [['Beranda', 'beranda'], ['Katalog Barang', 'katalog'], ['Login', 'login'], ['Registrasi', 'register']],
    };
    // Jumlah notifikasi belum dibaca (badge di navbar; diperbarui JS tiap 60 detik).
    $unread = $role === 'mahasiswa' ? auth()->user()->unreadNotifications()->count() : 0;
@endphp
<body @class(['min-h-screen antialiased flex flex-col', 'lg:flex-row' => $role !== 'guest'])>
    @if ($role === 'guest')
    <header data-nav class="group sticky top-0 z-20 transition-all duration-300 data-[scrolled]:px-3 data-[scrolled]:pt-3">
        <div class="mx-auto grid max-w-full grid-cols-[1fr_auto] items-center gap-3 bg-white/95 px-6 py-4 transition-all duration-300 group-data-[scrolled]:max-w-6xl group-data-[scrolled]:rounded-3xl group-data-[scrolled]:py-3 group-data-[scrolled]:shadow-xl lg:grid-cols-[1fr_auto_1fr] lg:px-12 lg:group-data-[scrolled]:px-6">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 font-bold"><span class="grid size-10 place-items-center rounded-xl bg-brand text-white"><x-icon name="search" /></span>Campus Lost &amp; Found</a>
            <button type="button" class="rounded-lg border border-neutral-300 px-3 py-1.5 text-sm font-semibold lg:hidden" aria-controls="menu" aria-expanded="false"
                    onclick="this.setAttribute('aria-expanded', !document.getElementById('menu').classList.toggle('max-lg:hidden'))">Menu</button>
            <nav id="menu" class="max-lg:hidden max-lg:col-span-2 flex flex-col gap-1 rounded-2xl bg-blue-50 p-1.5 text-sm font-semibold lg:flex-row" aria-label="Navigasi utama">
                @foreach ([['Beranda', route('beranda'), request()->routeIs('beranda'), 'atas'], ['Katalog Barang', route('katalog'), request()->routeIs('katalog*'), null], ['Tentang', route('beranda').'#tentang', false, 'tentang'], ['Bantuan', route('beranda').'#bantuan', false, 'bantuan']] as [$label, $url, $aktif, $bagian])
                    <a href="{{ $url }}" data-bagian="{{ $bagian }}" aria-current="{{ $aktif ? 'true' : 'false' }}" class="relative rounded-xl px-6 py-3 transition hover:bg-blue-100 aria-[current=true]:bg-brand aria-[current=true]:text-white aria-[current=true]:shadow-lg aria-[current=true]:after:absolute aria-[current=true]:after:bottom-1 aria-[current=true]:after:left-1/2 aria-[current=true]:after:size-1.5 aria-[current=true]:after:-translate-x-1/2 aria-[current=true]:after:rounded-full aria-[current=true]:after:bg-white/70">{{ $label }}</a>
                @endforeach
                <a href="{{ route('login') }}" class="rounded-xl px-5 py-2.5 lg:hidden">Login</a>
                <a href="{{ route('register') }}" class="rounded-xl px-5 py-2.5 lg:hidden">Registrasi</a>
            </nav>
            <div class="hidden items-center justify-end gap-2 lg:flex">
                <a href="{{ route('login') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-blue-50">Login</a>
                <a href="{{ route('register') }}" class="btn-primary">Registrasi</a>
            </div>
        </div>
    </header>
    <script>
        addEventListener('DOMContentLoaded', () => {
            const nav = document.querySelector('[data-nav]');
            const bagian = ['tentang', 'bantuan'].map((id) => document.getElementById(id)).filter(Boolean);
            const update = () => {
                nav.toggleAttribute('data-scrolled', scrollY > 20);
                if (! bagian.length) return; // bukan di Beranda
                const mentok = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
                const aktif = mentok ? 'bantuan' : bagian.filter((b) => b.getBoundingClientRect().top < 160).pop()?.id ?? 'atas';
                document.querySelectorAll('[data-bagian]').forEach((a) => { if (a.dataset.bagian) a.setAttribute('aria-current', a.dataset.bagian === aktif); });
            };
            addEventListener('scroll', update, { passive: true });
            update();
        });
    </script>
    @else
    <header @class(['bg-navy text-white lg:w-60 lg:shrink-0' => $role !== 'guest', 'sticky top-0 z-20 border-b border-neutral-200 bg-white text-ink' => $role === 'guest'])>
        <div @class(['flex flex-wrap items-center justify-between gap-3 p-4', 'lg:sticky lg:top-0 lg:flex-col lg:items-stretch lg:gap-6' => $role !== 'guest', 'mx-auto max-w-6xl' => $role === 'guest'])>
            <a href="{{ route('beranda') }}" class="text-lg font-bold">Campus Lost &amp; Found</a>
            <button type="button" class="rounded-lg border border-current/30 px-3 py-1.5 text-sm font-semibold lg:hidden" aria-controls="menu" aria-expanded="false"
                    onclick="this.setAttribute('aria-expanded', !document.getElementById('menu').classList.toggle('max-lg:hidden'))">Menu</button>
            <nav id="menu" @class(['max-lg:hidden w-full flex flex-col gap-1 text-sm font-semibold', 'lg:w-auto lg:flex-row lg:mx-auto lg:rounded-2xl lg:bg-blue-50 lg:p-1.5' => $role === 'guest']) aria-label="Navigasi utama">
                @foreach ($links as [$label, $route])
                    <a href="{{ route($route) }}" @class(['flex items-center justify-between rounded-lg px-3 py-2', 'bg-brand text-white' => request()->routeIs($route), 'hover:bg-navy-soft' => $role !== 'guest' && ! request()->routeIs($route), 'hover:bg-blue-100' => $role === 'guest' && ! request()->routeIs($route)])><span class="flex items-center gap-3">@if ($role !== 'guest')<x-icon :name="['dashboard'=>'grid','admin.dashboard'=>'grid','laporan.create'=>'file','klaim.index'=>'bag','status.index'=>'clock','notifikasi.index'=>'bell','admin.users.index'=>'card'][$route] ?? 'search'" class="size-4" />@endif{{ $label }}</span>@if ($route === 'notifikasi.index')<span data-notif-badge data-endpoint="{{ route('api.notifikasi.jumlah') }}">@if ($unread > 0)<span class="ml-2 inline-block min-w-5 rounded-full bg-red-600 px-1.5 text-center text-xs font-bold">{{ $unread > 99 ? '99+' : $unread }}<span class="sr-only"> belum dibaca</span></span>@endif</span>@endif</a>
                @endforeach
                @if ($role !== 'guest')
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="w-full rounded-lg px-3 py-2 text-left hover:bg-navy-soft">Logout</button>
                    </form>
                @endif
            </nav>
        </div>
    </header>
    @endif

    <div class="flex min-w-0 flex-1 flex-col">
        @auth
            <div class="flex items-center justify-between gap-3 border-b border-neutral-200 bg-white px-4 py-3 text-sm sm:px-6">
                <span class="text-neutral-500">Workspace / @yield('title')</span>
                <span class="flex items-center gap-3">
                    @if ($role === 'mahasiswa')<a href="{{ route('notifikasi.index') }}" aria-label="Notifikasi" class="relative"><x-icon name="bell" />@if ($unread)<span class="absolute -right-0.5 -top-0.5 size-2 rounded-full bg-red-600"></span>@endif</a>@endif
                    <span class="grid size-8 place-items-center rounded-full bg-blue-50 font-bold text-brand">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden font-semibold sm:inline">{{ auth()->user()->name }}</span>
                </span>
            </div>
        @endauth
        @yield('hero')
        <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-8 sm:px-6">
            <div data-flash aria-live="polite"></div>
            @foreach (['status' => 'border-green-300 bg-green-50 text-green-800', 'error' => 'border-red-300 bg-red-50 text-red-800'] as $key => $warna)
                @if (session($key))
                    <div class="mx-auto mb-6 max-w-3xl rounded-xl border px-4 py-3 text-sm font-semibold {{ $warna }}" role="status">{{ session($key) }}</div>
                @endif
            @endforeach
            @yield('content')
        </main>
        <footer class="border-t border-neutral-200 px-4 py-4 text-center text-sm">
            <p class="font-semibold">Campus Lost &amp; Found</p>
            <p class="text-neutral-500">Sistem Informasi Barang Hilang dan Ditemukan</p>
        </footer>
    </div>
</body>
</html>
