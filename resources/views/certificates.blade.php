<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">@include('partials.favicon')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.seo', ['title' => __('portfolio.page_026'), 'description' => __('portfolio.seo_cert_desc'), 'path' => '/certificates'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" integrity="sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e" crossorigin="anonymous"></script>
    <style>
        .glass-card {
            background: rgba(12, 12, 19, 0.85);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.07);
        }
    </style>
    <style>@media (max-width: 768px) {
        .blur-\[140px\], .blur-\[160px\] { display: none; }
        .glass-card, header { backdrop-filter: none !important; }
    }</style>
    <style>
        /* Tablet: header turun agar tidak tertimpa tombol bahasa */
        @media (min-width: 768px) and (max-width: 1023px) { header { top: 56px; } .cert-grid > div { min-width: 0; overflow-wrap: anywhere; } }
        /* Khusus HP; desktop tidak berubah */
        @media (max-width: 767px) {
            header { top: 56px; left: 12px; right: 12px; border-radius: 1.25rem; }
            header > div { height: auto; min-height: 64px; padding: 10px 12px; gap: 8px; }
            header > div > a:first-child { flex: none; }
            header > div > a:nth-child(2) { flex: 1; min-width: 0; justify-content: center; }
            header > div > a:nth-child(2) > div { display: none; }
            header > div > a:nth-child(2) > span { font-size: 11px; letter-spacing: .05em; text-align: center; }
            header > div > div:last-child { flex: none; padding: 6px 8px; font-size: 9px; }
            main { padding: 9.5rem 1rem 4rem; }
            main > div:first-child { margin-bottom: 2.5rem; }
            main h1 { font-size: clamp(1.75rem, 8.5vw, 2.5rem); line-height: 1.15; overflow-wrap: anywhere; }
            .cert-grid { grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }
            .cert-grid > div { min-width: 0; padding: 1rem; overflow-wrap: anywhere; }
            .cert-preview { aspect-ratio: 1.414 / 1; }
            .cert-preview img { object-fit: contain; }
            .cert-pdf-canvas { width: auto !important; height: auto !important; max-width: 100%; max-height: 100%; }
            .cert-meta { flex-wrap: wrap; gap: .5rem; }
            .cert-actions { flex-direction: column; align-items: stretch; margin-top: 1rem; padding-top: 1rem; }
            .cert-actions > a { flex: none; width: 100%; min-height: 48px; }
            footer { padding-left: 1rem; padding-right: 1rem; }
        }
    </style>
</head>
<body class="bg-obsidian text-gray-100 font-sans antialiased selection:bg-neonRed selection:text-white relative overflow-x-hidden">
<nav aria-label="Language selector" style="position:fixed;top:12px;right:14px;z-index:9999;display:flex;gap:4px;padding:5px 7px;border:1px solid rgba(255,255,255,.18);border-radius:10px;background:rgba(5,3,8,.88);backdrop-filter:blur(12px);font:700 11px monospace;">
    <a href="{{ route('locale.switch', ['lang' => 'id']) }}" lang="id" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'id' ? '#fff' : '#9ca3af' }};background:{{ app()->getLocale() === 'id' ? '#ff1736' : 'transparent' }};">ID</a>
    <a href="{{ route('locale.switch', ['lang' => 'en']) }}" lang="en" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'en' ? '#fff' : '#9ca3af' }};background:{{ app()->getLocale() === 'en' ? '#ff1736' : 'transparent' }};">EN</a>
</nav>


    <!-- Atmospheric Glow Gradients in Background -->
    <div class="absolute top-0 left-1/4 w-[600px] h-[600px] bg-neonRed/10 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="absolute top-1/3 right-1/4 w-[500px] h-[500px] bg-indigo-600/10 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="absolute bottom-1/4 left-1/3 w-[700px] h-[700px] bg-purple-600/5 rounded-full blur-[160px] pointer-events-none"></div>

    <!-- Navbar -->
    <header class="fixed top-4 left-4 right-4 max-w-7xl mx-auto z-50 bg-obsidian/85 backdrop-blur-3xl border border-borderSubtle rounded-3xl transition-all duration-300 shadow-[0_20px_50px_rgba(0,0,0,0.9)]">
        <div class="px-6 h-20 flex items-center justify-between">
            <a href="/" class="flex items-center space-x-3 group text-xs font-mono uppercase tracking-widest text-white">
                <div class="w-10 h-10 rounded-2xl glass-card flex items-center justify-center border border-neonRed/50 group-hover:border-neonRed transition shadow-lg shadow-neonGlow">
                    <i class="fa-solid fa-arrow-left text-neonRed text-sm"></i>
                </div>
                <span class="hidden sm:inline">{{ __('portfolio.page_027') }}</span>
            </a>
            
            <a href="/" class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-xl glass-card flex items-center justify-center border border-neonRed/40">
                    <i class="fa-solid fa-cube text-neonRed text-xs"></i>
                </div>
                <span class="text-sm font-black tracking-widest text-white font-mono">FARREL BALAPRADHANA</span>
            </a>

            <div class="flex items-center space-x-2 text-[10px] font-mono text-gray-400 bg-obsidian border border-borderSubtle px-3 py-1.5 rounded-xl">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                <span>{{ __('portfolio.page_028') }}</span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="pt-36 pb-28 max-w-7xl mx-auto px-6 relative z-10">
        <div class="space-y-4 mb-16 text-center max-w-2xl mx-auto">
            <span class="text-xs font-mono uppercase tracking-widest text-neonRed bg-neonRed/10 px-4 py-1.5 rounded-full border border-neonRed/20 inline-flex items-center space-x-2 shadow-lg shadow-neonGlow">
                <span class="w-2 h-2 rounded-full bg-neonRed animate-ping"></span>
                <span>{{ __('portfolio.page_029') }}</span>
            </span>
            <h1 class="text-4xl sm:text-5xl font-black text-white tracking-tight">{{ __('portfolio.page_030') }}</h1>
            <p class="text-gray-400 text-sm font-light leading-relaxed">{{ __('portfolio.page_031') }}</p>
        </div>

        <div class="cert-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse($certificates as $cert)
            <div class="glass-card rounded-3xl overflow-hidden border border-borderSubtle group hover:border-neonRed transition duration-500 flex flex-col justify-between shadow-2xl p-6 relative">
                <!-- Absolute glowing accent badge -->
                <div class="absolute -top-12 -right-12 w-28 h-28 bg-neonRed/10 rounded-full blur-2xl group-hover:bg-neonRed/20 transition duration-500 pointer-events-none"></div>

                <div class="space-y-5 relative z-10">
                    <div class="cert-preview relative overflow-hidden aspect-video bg-obsidian rounded-2xl border border-borderSubtle flex items-center justify-center group-hover:border-neonRed/50 transition shadow-inner">
                        @if($cert->pdf_file || isset($cert->pdf_path))
                        <div class="absolute inset-0 w-full h-full bg-obsidian flex items-center justify-center overflow-hidden cursor-pointer" onclick="window.open(@js(asset('storage/' . ($cert->pdf_file ?? $cert->pdf_path))), '_blank')">
                            <canvas class="cert-pdf-canvas w-full h-full object-contain" data-pdf="{{ asset('storage/' . ($cert->pdf_file ?? $cert->pdf_path)) }}"></canvas>
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition duration-300 flex items-center justify-center space-x-2 backdrop-blur-xs">
                                <span class="bg-neonRed text-white text-xs font-mono font-bold px-3 py-1.5 rounded-xl shadow-lg">{{ __('portfolio.page_032') }}</span>
                            </div>
                        </div>
                        @elseif($cert->image)
                        <img loading="lazy" decoding="async" src="{{ $cert->image }}" alt="{{ $cert->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                        @else
                        <div class="absolute inset-0 bg-gradient-to-tr from-obsidian via-panel to-borderSubtle opacity-80"></div>
                        <div class="relative z-10 flex flex-col items-center justify-center space-y-2 text-center p-4">
                            <i class="fa-solid fa-file-pdf text-3xl text-neonRed group-hover:scale-110 transition duration-300"></i>
                            <span class="text-[10px] font-mono text-gray-300 uppercase tracking-widest">PDF Certificate Document</span>
                        </div>
                        @endif
                    </div>

                    <div class="space-y-2">
                        <div class="cert-meta flex items-center justify-between text-xs font-mono text-gray-400">
                            <span class="text-neonRed font-bold uppercase tracking-wider bg-neonRed/10 px-2.5 py-1 rounded-lg border border-neonRed/20">{{ $cert->issuer }}</span>
                            <span class="bg-obsidian px-2.5 py-1 rounded-lg border border-borderSubtle font-mono text-gray-300">{{ $cert->date }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-white group-hover:text-neonRed transition leading-snug">{{ $cert->title }}</h3>
                    </div>
                </div>

                <div class="cert-actions pt-6 mt-6 border-t border-borderSubtle flex items-center gap-3 relative z-10">
                    @if($cert->pdf_file || isset($cert->pdf_path))
                    <a href="{{ asset('storage/' . ($cert->pdf_file ?? $cert->pdf_path)) }}" target="_blank" class="flex-1 bg-neonRed hover:bg-red-600 text-white py-3 rounded-xl text-xs font-mono font-bold uppercase tracking-wider transition flex items-center justify-center space-x-2 shadow-lg shadow-neonGlow group-hover:scale-[1.02]">
                        <span>{{ __('portfolio.page_033') }}</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                    @endif
                    @if($cert->credential_url)
                    <a href="{{ $cert->credential_url }}" target="_blank" class="flex-1 bg-obsidian hover:bg-borderSubtle text-gray-300 hover:text-white py-3 rounded-xl text-xs font-mono font-bold uppercase tracking-wider border border-borderSubtle transition flex items-center justify-center space-x-2">
                        <span>{{ __('portfolio.page_034') }}</span>
                        <i class="fa-solid fa-shield-check text-[10px] text-emerald-400"></i>
                    </a>
                    @endif
                </div>
            </div>
            @empty
            <div class="col-span-3 text-center py-20 glass-card rounded-3xl border border-borderSubtle space-y-3">
                <i class="fa-solid fa-certificate text-4xl text-gray-600"></i>
                <p class="text-gray-400 text-sm font-mono">{{ __('portfolio.page_035') }}</p>
            </div>
            @endforelse
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-obsidian border-t border-borderSubtle py-12 text-center text-xs font-mono text-gray-500">
        <p>{{ __('portfolio.page_036') }}</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (!window.pdfjsLib) return;
            pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('assets/pdfjs/pdf.worker.min.js') }}';

            const renderPdf = async function(canvas) {
                const pdfUrl = canvas.getAttribute('data-pdf');
                if (!pdfUrl) return;
                try {
                    const loadingTask = pdfjsLib.getDocument({
                        url: pdfUrl,
                        cMapUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/cmaps/',
                        cMapPacked: true,
                        withCredentials: false
                    });
                    const pdf = await loadingTask.promise;
                    const page = await pdf.getPage(1);

                    const parent = canvas.parentElement;
                    const targetWidth = parent.clientWidth || 400;
                    const targetHeight = parent.clientHeight || 225;

                    const unscaledViewport = page.getViewport({ scale: 1 });
                    const scaleX = targetWidth / unscaledViewport.width;
                    const scaleY = targetHeight / unscaledViewport.height;
                    const sharp = window.innerWidth < 768 ? Math.min(window.devicePixelRatio || 1, 2) : 1; // tajam di layar HP
                    const scale = Math.min(scaleX, scaleY) * sharp;

                    const scaledViewport = page.getViewport({ scale: scale });

                    canvas.width = scaledViewport.width;
                    canvas.height = scaledViewport.height;
                    canvas.style.width = scaledViewport.width / sharp + 'px';
                    canvas.style.height = scaledViewport.height / sharp + 'px';

                    const context = canvas.getContext('2d');
                    await page.render({ canvasContext: context, viewport: scaledViewport }).promise;
                } catch (err) {
                    console.error('Cert PDF render error:', err);
                }
            };

            const canvases = document.querySelectorAll('.cert-pdf-canvas');
            if (!('IntersectionObserver' in window)) return canvases.forEach(renderPdf);
            const io = new IntersectionObserver(list => list.forEach(e => {
                if (!e.isIntersecting) return;
                io.unobserve(e.target);
                renderPdf(e.target);
            }), { rootMargin: '200px' });
            canvases.forEach(c => io.observe(c));
        });
    </script>

</body>
</html>
