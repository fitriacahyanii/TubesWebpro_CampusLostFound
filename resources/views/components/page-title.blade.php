@props(['title', 'subtitle' => null])
<div class="mb-6">
    <p class="text-xs font-bold uppercase tracking-wide text-brand">@yield('title')</p>
    <h1 class="text-2xl text-ink sm:text-3xl">{{ $title }}</h1>
    @if ($subtitle)<p class="mt-1 text-sm text-neutral-500">{{ $subtitle }}</p>@endif
</div>
