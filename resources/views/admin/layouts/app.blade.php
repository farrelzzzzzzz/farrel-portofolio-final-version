<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">@include('partials.favicon')@include('partials.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Farrel Control Center</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <style>
        body{background:var(--t-bg-08080b,#08080b);color:var(--t-tx-d4d4d8,#d4d4d8);font-family:'Instrument Sans',system-ui,sans-serif;margin:0}
        .ad-side{position:fixed;inset:0 auto 0 0;width:240px;background:var(--t-bg-0e0e13,#0e0e13);border-right:1px solid var(--t-bd-23232c,#23232c);padding:1rem .75rem;overflow-y:auto;z-index:45;box-sizing:border-box}
        .ad-brand{display:block;color:var(--t-tx-fff,#fff);font-weight:800;padding:.25rem .75rem 1rem;text-decoration:none}
        .ad-side h2{font-size:.68rem;text-transform:uppercase;letter-spacing:.1em;color:var(--t-tx-8b8b94,#8b8b94);margin:1.1rem .75rem .35rem}
        .ad-side a.ad-link{display:flex;gap:.65rem;align-items:center;min-height:40px;padding:0 .75rem;border-radius:8px;color:var(--t-tx-d4d4d8,#d4d4d8);text-decoration:none;font-size:.88rem}
        .ad-link i{width:18px;text-align:center}.ad-link:hover{background:var(--t-bg-1a1a22,#1a1a22);color:var(--t-tx-fff,#fff)}
        .ad-link[aria-current=page]{background:#e50914;color:#fff;font-weight:600}
        .ad-wrap{margin-left:240px;min-width:0}
        .ad-top{position:sticky;top:0;z-index:40;display:flex;align-items:center;gap:.75rem;padding:.65rem 1.25rem;background:var(--t-bg-0e0e13,#0e0e13);border-bottom:1px solid var(--t-bd-23232c,#23232c)}
        .ad-top strong{flex:1;color:var(--t-tx-fff,#fff)}
        .ad-btn{display:inline-flex;align-items:center;gap:.4rem;min-height:38px;padding:0 .85rem;border:1px solid var(--t-bd-30303a,#30303a);border-radius:8px;background:transparent;color:var(--t-tx-e4e4e7,#e4e4e7);font:600 .82rem inherit;text-decoration:none;cursor:pointer}
        .ad-btn:hover{border-color:#e50914;color:var(--t-tx-fff,#fff)}
        #ad-menu{display:none}.ad-shade{display:none}
        .ad-side a:focus-visible,.ad-btn:focus-visible{outline:2px solid var(--t-bd-fff,#fff);outline-offset:2px}
        @media (max-width:900px){
            .ad-side{transform:translateX(-100%);visibility:hidden;transition:transform .2s,visibility .2s}
            .ad-open .ad-side{transform:none;visibility:visible}
            .ad-open .ad-shade{display:block;position:fixed;inset:0;background:#000a;z-index:42}
            .ad-wrap{margin-left:0}#ad-menu{display:inline-flex}.ad-label{display:none}
            input,select,textarea{font-size:16px!important}
        }
    </style>
</head>
<body>
    @php
        $filterKey = [\App\Http\Controllers\ProjectController::class, 'filterKey'];
        $section = match (true) {
            request()->routeIs('admin.dashboard') => 'dashboard',
            request()->routeIs('admin.assets') => request()->route('type'),
            request()->routeIs('admin.projects.edit') => $filterKey(request()->route('project')->category),
            request()->routeIs('admin.certificates.*') => 'certificate',
            request()->routeIs('admin.magazines.*') => 'magazine',
            request()->routeIs('admin.showcase.*') => 'website',
            request()->routeIs('admin.settings') => 'settings',
            request()->routeIs('admin.smtp.*') => 'smtp',
            default => null,
        };
        $asset = fn ($key, $icon, $label) => [$key, route('admin.assets', $key), $icon, $label];
        $menu = [
            'Konten' => [
                ['dashboard', route('admin.dashboard'), 'fa-gauge-high', 'Dashboard'],
                $asset('3d', 'fa-cube', '3D Design'),
                $asset('image', 'fa-image', 'Images'),
                $asset('video', 'fa-video', 'Videos'),
                $asset('figma', 'fa-pen-ruler', 'Figma'),
                $asset('canva', 'fa-palette', 'Canva'),
                $asset('magazine', 'fa-book-open', 'Magazines'),
                $asset('certificate', 'fa-certificate', 'Certificates'),
                $asset('website', 'fa-globe', 'Website Showcase'),
            ],
        ];
        // Data lama berkategori di luar daftar tetap dapat dijangkau
        if (\App\Models\Project::whereNotIn('category', array_values(\App\Http\Controllers\ProjectController::CATEGORY_MAP))->exists()) {
            $menu['Konten'][] = $asset('other', 'fa-folder-open', 'Lainnya');
        }
        $current = collect($menu)->flatten(1)->firstWhere(0, $section)[3] ?? 'Admin';
    @endphp
    <aside class="ad-side" id="ad-side">
        <a href="{{ route('admin.dashboard') }}" class="ad-brand">FARREL<span style="color:var(--t-tx-e50914,#e50914)">.</span> Control Center</a>
        <nav aria-label="Menu admin">
            @foreach ($menu as $group => $items)
                <h2>{{ $group }}</h2>
                @foreach ($items as [$key, $url, $icon, $label])
                    <a class="ad-link" href="{{ $url }}" @if ($section === $key) aria-current="page" @endif><i class="fa-solid {{ $icon }}"></i>{{ $label }}</a>
                @endforeach
            @endforeach
        </nav>
    </aside>
    <div class="ad-shade" data-close></div>
    <div class="ad-wrap">
        <header class="ad-top">
            <button type="button" class="ad-btn" id="ad-menu" aria-controls="ad-side" aria-expanded="false" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
            <strong>{{ $current }}</strong>
            @include('partials.theme-toggle')
            <a href="/" target="_blank" class="ad-btn" aria-label="Lihat Web"><i class="fa-solid fa-arrow-up-right-from-square"></i><span class="ad-label">Lihat Web</span></a>
            <form action="{{ route('admin.logout') }}" method="POST" style="margin:0">
                @csrf
                <button type="submit" class="ad-btn" aria-label="Logout"><i class="fa-solid fa-right-from-bracket"></i><span class="ad-label">Logout</span></button>
            </form>
        </header>
        <main>
            @sectionMissing('own-flash')
                @if (session('success'))<div class="ad-flash ok" role="status"><span>{{ session('success') }}</span><button type="button" aria-label="Tutup">&times;</button></div>@endif
                @if (session('warning'))<div class="ad-flash warn" role="status"><span>{{ session('warning') }}</span><button type="button" aria-label="Tutup">&times;</button></div>@endif
                @if (($errors ?? null)?->any())<div class="ad-flash err" role="alert"><span>@foreach ($errors->all() as $error){{ $error }}<br>@endforeach</span><button type="button" aria-label="Tutup">&times;</button></div>@endif
            @endif
            @yield('content')
        </main>
    </div>
    <script>
        (() => {
            const btn = document.getElementById('ad-menu');
            const set = open => { document.body.classList.toggle('ad-open', open); btn.setAttribute('aria-expanded', open); };
            btn.addEventListener('click', () => set(!document.body.classList.contains('ad-open')));
            document.querySelector('[data-close]').addEventListener('click', () => set(false));
            document.addEventListener('keydown', e => { if (e.key === 'Escape') set(false); });
        })();
    </script>
    @include('admin.partials.forms-assets')
    @stack('scripts')
</body>
</html>
