<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="UTF-8">@include('partials.favicon')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.seo', ['title' => __('portfolio.page_037'), 'noindex' => true])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <style>
        .glass-card { background: rgba(15, 15, 20, 0.7); backdrop-filter: blur(20px); }
        .bg-obsidian { background-color: #09090b; }
        .text-neonRed { color: #ff2a2a; }
        .bg-neonRed { background-color: #ff2a2a; }
        .border-borderSubtle { border-color: rgba(255, 255, 255, 0.08); }
    </style>
</head>
<body class="bg-obsidian text-white min-h-screen flex flex-col font-sans selection:bg-neonRed selection:text-white">
<nav aria-label="Language selector" style="position:fixed;top:12px;right:14px;z-index:9999;display:flex;gap:4px;padding:5px 7px;border:1px solid rgba(255,255,255,.18);border-radius:10px;background:rgba(5,3,8,.88);backdrop-filter:blur(12px);font:700 11px monospace;">
    <a href="{{ route('locale.switch', ['lang' => 'id']) }}" lang="id" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'id' ? '#fff' : '#9ca3af' }};background:{{ app()->getLocale() === 'id' ? '#ff1736' : 'transparent' }};">ID</a>
    <a href="{{ route('locale.switch', ['lang' => 'en']) }}" lang="en" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'en' ? '#fff' : '#9ca3af' }};background:{{ app()->getLocale() === 'en' ? '#ff1736' : 'transparent' }};">EN</a>
</nav>


    <header class="border-b border-borderSubtle sticky top-0 z-50 glass-card">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
            <a href="/" class="flex items-center space-x-3 text-lg font-black tracking-wider">
                <span class="w-2.5 h-2.5 rounded-full bg-neonRed animate-ping"></span>
                <span>FARREL BALAPRADHANA</span>
            </a>
            <nav class="hidden md:flex items-center space-x-6 text-xs font-mono uppercase tracking-widest text-gray-400">
                <a href="/" class="hover:text-neonRed transition">{{ __('portfolio.page_038') }}</a>
            </nav>
        </div>
    </header>

    <main class="flex-grow py-16 px-6 max-w-7xl mx-auto w-full">
        <div class="mb-12 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <span class="text-xs font-mono uppercase tracking-widest text-neonRed bg-neonRed/10 px-4 py-1.5 rounded-full border border-neonRed/20">Assets Filter: {{ ucfirst($type ?? 'All') }}</span>
                <h1 class="text-4xl font-black text-white mt-4">{{ __('portfolio.page_039') }}</h1>
                <p class="text-gray-400 text-sm mt-2 font-light">{{ __('portfolio.page_040') }}</p>
            </div>
            
            <div class="flex flex-wrap gap-2">
                <a href="/assets/all" class="px-5 py-2.5 rounded-xl text-xs font-mono font-bold uppercase transition {{ ($type == 'all' || !$type) ? 'bg-neonRed text-white shadow-lg' : 'glass-card text-gray-300 border border-borderSubtle' }}">{{ __('portfolio.page_041') }}</a>
                <a href="/assets/projects" class="px-5 py-2.5 rounded-xl text-xs font-mono font-bold uppercase transition {{ ($type == 'projects') ? 'bg-neonRed text-white shadow-lg' : 'glass-card text-gray-300 border border-borderSubtle' }}">Projects ({{ $stats['projects'] ?? 0 }})</a>
                <a href="/assets/magazines" class="px-5 py-2.5 rounded-xl text-xs font-mono font-bold uppercase transition {{ ($type == 'magazines') ? 'bg-neonRed text-white shadow-lg' : 'glass-card text-gray-300 border border-borderSubtle' }}">Magazines ({{ $stats['magazines'] ?? 0 }})</a>
                <a href="/assets/certificates" class="px-5 py-2.5 rounded-xl text-xs font-mono font-bold uppercase transition {{ ($type == 'certificates') ? 'bg-neonRed text-white shadow-lg' : 'glass-card text-gray-300 border border-borderSubtle' }}">Certificates ({{ $stats['certificates'] ?? 0 }})</a>
            </div>
        </div>

        @if(isset($projects) && count($projects) > 0 && ($type == 'all' || $type == 'projects'))
        <div class="mb-16">
            <h2 class="text-2xl font-bold mb-6 text-white border-l-4 border-neonRed pl-4">{{ __('portfolio.page_042') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($projects as $project)
                <a href="{{ route('project.show', $project->slug) }}" class="glass-card border border-borderSubtle rounded-3xl overflow-hidden flex flex-col">
                    @if($project->thumbnail)<img src="{{ $project->thumbnail }}" alt="{{ $project->title }}" loading="lazy" decoding="async" style="width:100%;aspect-ratio:16/9;object-fit:cover">@endif
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-white">{{ $project->title }}</h3>
                        <p class="text-gray-400 text-sm mt-2">{{ \Illuminate\Support\Str::limit($project->short_description ?: html_entity_decode(strip_tags(\Illuminate\Support\Str::markdown((string) $project->description, ['html_input' => 'strip']))), 140) }}</p>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
        @endif

        @if(isset($magazines) && count($magazines) > 0 && ($type == 'all' || $type == 'magazines'))
        <div class="mb-16">
            <h2 class="text-2xl font-bold mb-6 text-white border-l-4 border-neonRed pl-4">{{ __('portfolio.page_043') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($magazines as $magazine)
                <div class="glass-card border border-borderSubtle rounded-3xl overflow-hidden flex flex-col justify-between p-6">
                    <h3 class="text-xl font-bold text-white">{{ $magazine->title }}</h3>
                    <p class="text-gray-400 text-sm mt-2 leading-relaxed">{{ $magazine->description }}</p>
                    <a href="{{ route('magazine.show', $magazine->id) }}" class="mt-6 inline-block text-xs font-mono text-neonRed font-bold hover:underline">{{ __('portfolio.page_044') }}</a>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @if((!isset($projects) || count($projects) == 0) && (!isset($magazines) || count($magazines) == 0))
        <div class="text-center py-24 glass-card border border-borderSubtle rounded-3xl">
            <p class="text-gray-400 font-mono">No assets found for category "{{ $type ?? 'all' }}".</p>
        </div>
        @endif
    </main>

    <footer class="border-t border-borderSubtle py-8 text-center text-xs text-gray-500 font-mono">
        &copy; 2026 Farrel Balapradhana. All rights reserved.
    </footer>
</body>
</html>
