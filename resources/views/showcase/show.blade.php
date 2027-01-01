<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">@include('partials.favicon')@include('partials.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.seo', ['title' => $site->title.' — Farrel Balapradhana', 'description' => \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown((string) $site->description, ['html_input' => 'strip'])), 160), 'path' => '/web-showcase/'.$site->id, 'noindex' => ! $site->is_published])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <style>
        .md{color:var(--t-tx-d1d5db,#d1d5db);line-height:1.75;overflow-wrap:anywhere}.md>*+*{margin-top:1rem}
        .md h1,.md h2,.md h3{color:var(--t-tx-fff,#fff);font-weight:800;line-height:1.3}.md h1{font-size:1.5rem}.md h2{font-size:1.25rem;margin-top:2rem}.md h3{font-size:1.05rem}
        .md ul{list-style:disc;padding-left:1.4rem}.md ol{list-style:decimal;padding-left:1.4rem}.md a{color:var(--t-tx-ff1736,#ff1736);text-decoration:underline}
        .md table{display:block;overflow-x:auto;border-collapse:collapse;font-size:.9rem}.md th,.md td{border:1px solid var(--t-bd-2c2c36,#2c2c36);padding:.5rem .75rem;text-align:left}.md th{color:var(--t-tx-fff,#fff);background:var(--t-bg-15151d,#15151d)}
        .md code{background:var(--t-bg-15151d,#15151d);border-radius:4px;padding:.1rem .35rem;font-size:.85em}.md pre{background:var(--t-bg-0b0b0f,#0b0b0f);border:1px solid var(--t-bd-2c2c36,#2c2c36);border-radius:12px;padding:1rem;overflow-x:auto}.md pre code{background:none;padding:0}
        .thumb-full .wp{aspect-ratio:auto;display:block;padding:0}.thumb-full .wp img{position:static;display:block;height:auto}.thumb-full .wp:has(img) span{display:none}.thumb-full .wp span{display:block;padding:3rem 1rem}
    </style>
</head>
<body class="bg-darkBg text-gray-100 font-sans antialiased selection:bg-accentRed selection:text-white">
<nav aria-label="Language selector" style="position:fixed;top:12px;right:14px;z-index:9999;display:flex;gap:4px;padding:5px 7px;border:1px solid var(--t-bd-rgba-255-255-255-p18,rgba(255,255,255,.18));border-radius:10px;background:var(--t-bg-rgba-5-3-8-p88,rgba(5,3,8,.88));backdrop-filter:blur(12px);font:700 11px monospace;">
    <a href="{{ route('locale.switch', ['lang' => 'id']) }}" lang="id" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'id' ? '#fff' : 'var(--t-tx-9ca3af,#9ca3af)' }};background:{{ app()->getLocale() === 'id' ? '#ff1736' : 'transparent' }};">ID</a>
    <a href="{{ route('locale.switch', ['lang' => 'en']) }}" lang="en" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'en' ? '#fff' : 'var(--t-tx-9ca3af,#9ca3af)' }};background:{{ app()->getLocale() === 'en' ? '#ff1736' : 'transparent' }};">EN</a>
</nav>


    <header class="sticky top-0 z-50 bg-darkBg/85 backdrop-blur-md border-b border-cardBorder">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="/" class="text-xl font-bold text-white flex items-center space-x-2">
                <i class="fa-solid fa-arrow-left text-sm text-accentRed"></i>
                <span>{{ __('portfolio.page_001') }}</span>
            </a>
            <div class="flex items-center gap-3">@include('partials.theme-toggle')<a href="/" class="text-2xl font-black tracking-wider text-white">FARREL<span class="text-accentRed">.</span></a></div>
        </div>
    </header>

    <main class="py-16 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="space-y-6">
            <div class="inline-flex items-center space-x-2 px-3 py-1 bg-accentRed/10 border border-accentRed/20 rounded-full text-accentRed text-xs font-bold uppercase tracking-widest">
                <span>{{ $site->category ?: 'Web Development' }}</span>
            </div>
            <h1 class="text-3xl sm:text-5xl font-black text-white leading-tight">{{ $site->title }}</h1>
            @if ($site->technologies)<p class="text-gray-400 text-lg">{{ $site->technologies }}</p>@endif

            @if ($site->thumbnail)
            <div class="thumb-full overflow-hidden rounded-3xl border border-cardBorder shadow-2xl">@include('showcase._preview', ['site' => $site])</div>
            @endif

            <div class="space-y-4 pt-6">
                <h2 class="text-2xl font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-globe text-accentRed"></i><span>Live Preview</span>
                </h2>
                @if ($site->embeddable !== false && str_starts_with($site->url, 'https:'))
                    {{-- iframe baru dibuat setelah tombol ditekan --}}
                    <x-lazy-embed :src="$site->url" :title="$site->title" />
                @else
                    <p class="text-sm text-gray-400">Website ini tidak mendukung live preview. Gunakan Visit Website.</p>
                @endif
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-gray-400 px-2">
                    <span>{{ parse_url($site->url, PHP_URL_HOST) }}</span>
                    <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer" class="text-accentRed font-semibold flex items-center space-x-1.5">
                        <span>Visit Website</span><i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                </div>
            </div>

            @if ($site->description)
            <div class="bg-cardBg border border-cardBorder rounded-2xl p-6 sm:p-8 space-y-4">
                <h2 class="text-xl font-bold text-white border-b border-cardBorder pb-3">{{ __('portfolio.page_013') }}</h2>
                <div class="md">{!! \Illuminate\Support\Str::markdown($site->description, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            </div>
            @endif

            <a href="{{ route('portfolio.index') }}#portfolio" class="inline-flex items-center space-x-2 px-5 py-3 border border-cardBorder rounded-xl text-sm font-bold text-white hover:border-accentRed transition">
                <i class="fa-solid fa-arrow-left text-accentRed"></i><span>Portfolio</span>
            </a>
        </div>
    </main>
</body>
</html>
