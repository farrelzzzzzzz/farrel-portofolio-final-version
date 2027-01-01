<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">@include('partials.favicon')@include('partials.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.seo', ['title' => $project->title.' — Farrel Balapradhana', 'description' => $project->short_description ?: $project->description, 'path' => '/project/'.rawurlencode($project->slug), 'image' => $project->thumbnail, 'work' => $project->title, 'noindex' => $project->status !== 'Published'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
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
                <span>{{ $project->category }}</span>
            </div>

            <h1 class="text-3xl sm:text-5xl font-black text-white leading-tight">{{ $project->title }}</h1>
            
            <p class="text-gray-400 text-lg leading-relaxed [overflow-wrap:anywhere]">{{ $project->short_description }}</p>

            @php
                $moreImages = $project->galleryOf('image')->map->url($project);
                $moreVideos = $project->galleryOf('video')->map->url($project);
            @endphp

            @if($moreImages->isNotEmpty())
                @include('partials.project-gallery', ['type' => 'image', 'title' => $project->title, 'slides' => [...array_filter([$project->thumbnail]), ...$moreImages]])
            @elseif($project->thumbnail)
            <div class="relative overflow-hidden rounded-3xl border border-cardBorder shadow-2xl aspect-video my-8">
                <img src="{{ $project->thumbnail }}" alt="{{ $project->title }}" decoding="async" class="w-full h-full object-cover">
            </div>
            @endif

            @if($moreVideos->isNotEmpty())
                @include('partials.project-gallery', ['type' => 'video', 'title' => $project->title, 'slides' => [...($project->video_file ? [str_starts_with($project->video_file, 'http') ? $project->video_file : asset('storage/' . ltrim($project->video_file, '/'))] : []), ...$moreVideos]])
            @elseif($project->video_file)
            <div class="space-y-4 pt-6">
                <h3 class="text-2xl font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-video text-neonRed"></i>
                    <span>{{ __('portfolio.page_002') }}</span>
                    <span class="ml-auto inline-flex items-center space-x-1.5 px-2.5 py-1 bg-neonRed/10 border border-neonRed/30 rounded-full text-[10px] font-mono font-bold text-neonRed uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-neonRed animate-pulse"></span>
                        <span>{{ __('portfolio.page_003') }}</span>
                    </span>
                </h3>
                <div class="relative w-full aspect-video bg-darkBg border border-cardBorder rounded-3xl overflow-hidden shadow-2xl">
                    <video controls preload="none" poster="{{ $project->thumbnail }}" class="w-full h-full object-cover">
                        <source src="{{ str_starts_with($project->video_file, 'http') ? $project->video_file : asset('storage/' . ltrim($project->video_file, '/')) }}" type="{{ str_ends_with(strtolower($project->video_file), '.webm') ? 'video/webm' : 'video/mp4' }}">
                        {{ __('portfolio.page_004') }}
                    </video>
                </div>
            </div>
            @endif

            @if($project->figma_url)
                @php
                    $figmaEmbedUrl = 'https://www.figma.com/embed?embed_host=share&url=' . urlencode($project->figma_url);
                @endphp
                <div class="space-y-4 pt-6">
                    <h3 class="text-2xl font-bold text-white flex items-center space-x-2">
                        <i class="fa-brands fa-figma text-indigo-400"></i>
                        <span>{{ __('portfolio.page_005') }}</span>
                        <span class="ml-auto inline-flex items-center space-x-1.5 px-2.5 py-1 bg-indigo-500/10 border border-indigo-500/30 rounded-full text-[10px] font-mono font-bold text-indigo-300 uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                            <span>{{ __('portfolio.page_006') }}</span>
                        </span>
                    </h3>
                    <div class="relative w-full h-[400px] sm:h-[500px] md:h-[600px] bg-darkBg border border-cardBorder rounded-3xl overflow-hidden shadow-2xl">
                        <x-lazy-embed :src="$figmaEmbedUrl" :title="$project->title" label="Preview Figma" style="height:100%;aspect-ratio:auto" />
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-gray-400 px-2">
                        <span class="flex items-center space-x-2">
                            <i class="fa-solid fa-hand-pointer text-indigo-400"></i>
                            <span>{{ __('portfolio.page_007') }}</span>
                        </span>
                        <a href="{{ $project->figma_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:text-indigo-300 font-semibold flex items-center space-x-1.5 transition shrink-0">
                            <i class="fa-brands fa-figma"></i>
                            <span>{{ __('portfolio.page_008') }}</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        </a>
                    </div>
                </div>
            @endif

            @if($project->canva_url)
                @php
                    $canva = parse_url($project->canva_url);
                    $isCanva = preg_match('/(^|\.)canva\.com$/i', $canva['host'] ?? '');
                    $path = preg_replace('#/(view|edit)/?$#', '', rtrim($canva['path'] ?? '', '/'));
                @endphp
                <div class="space-y-4 pt-6">
                    @if($isCanva)
                        <x-lazy-embed :src="'https://'.$canva['host'].$path.'/view?embed'" :title="$project->title" label="Preview Canva" />
                    @endif
                    <a href="{{ $project->canva_url }}" target="_blank" rel="noopener noreferrer" class="text-accentRed font-semibold hover:underline">{{ __('portfolio.content_086') }}</a>
                </div>
            @endif

            @if($project->model_file)
            <div class="space-y-4 pt-6">
                <h3 class="text-2xl font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-cube text-accentRed"></i>
                    <span>{{ __('portfolio.page_009') }}</span>
                </h3>
                <div class="relative w-full h-[500px] bg-darkBg border border-cardBorder rounded-3xl overflow-hidden shadow-2xl flex items-center justify-center" id="three-container">
                    <button type="button" id="three-start" class="px-5 py-3 bg-accentRed text-white text-sm font-bold rounded-xl">Muat model 3D</button>
                    <div id="three-loading" hidden class="text-gray-400 text-sm flex items-center space-x-2">
                        <i class="fa-solid fa-spinner fa-spin text-accentRed"></i>
                        <span>{{ __('portfolio.page_010') }}</span>
                    </div>
                </div>
                <div class="flex items-center justify-between text-xs text-gray-400 px-2">
                    <span>{{ __('portfolio.page_011') }}</span>
                    <a href="{{ $project->model_file }}" download class="text-accentRed hover:underline font-semibold flex items-center space-x-1">
                        <i class="fa-solid fa-download"></i>
                        <span>{{ __('portfolio.page_012') }}</span>
                    </a>
                </div>
            </div>

            <template id="three-code">
            <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" integrity="sha384-CI3ELBVUz9XQO+97x6nwMDPosPR5XvsxW2ua7N1Xeygeh1IxtgqtCkGfQY9WWdHu" crossorigin="anonymous"></script>
            <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js" integrity="sha384-wagZhIFgY4hD+7awjQjR4e2E294y6J2HSnd8eTNc15ZubTeQeVRZwhQJ+W6hnBsf" crossorigin="anonymous"></script>
            <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/OBJLoader.js" integrity="sha384-UWFC8mrevmKCZhKbJ/8/dqLrRAvHArRwJCKjwruJuXyhsebGMFsIK5zrn+R9r+fT" crossorigin="anonymous"></script>
            <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/STLLoader.js" integrity="sha384-QF8EmP6pyNE+i7WmcltzC4ddzFVKDxfn5WD5gXyKTSE4SCw0R25TI+q0LUlnf7tq" crossorigin="anonymous"></script>
            <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js" integrity="sha384-fljlqkjWlmSFjkESkQvm77heIZpoWmXEOzlCA7kOpGUH+95Zk0yGfQieWM2q136E" crossorigin="anonymous"></script>
            <script>
                const modelUrl = @js($project->model_file);
                const container = document.getElementById('three-container');
                const loading = document.getElementById('three-loading');

                // Fallback / Generic shape or OBJ Loader
                const scene = new THREE.Scene();
                scene.background = new THREE.Color(0x0b0b0f);

                const camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.1, 1000);
                camera.position.set(0, 5, 10);

                const renderer = new THREE.WebGLRenderer({ antialias: true });
                renderer.setSize(container.clientWidth, container.clientHeight);
            const dpr = Math.min(window.devicePixelRatio, 2);
            renderer.setPixelRatio(dpr);
                container.appendChild(renderer.domElement);

                const controls = new THREE.OrbitControls(camera, renderer.domElement);
                controls.enableDamping = true;
                controls.dampingFactor = 0.05;

                const ambientLight = new THREE.AmbientLight(0xffffff, 1.2);
                scene.add(ambientLight);

                const directionalLight = new THREE.DirectionalLight(0xffffff, 2);
                directionalLight.position.set(5, 10, 7);
                scene.add(directionalLight);

                const gridHelper = new THREE.GridHelper(20, 20, 0xe50914, 0x232330);
                gridHelper.position.y = -1;
                scene.add(gridHelper);

                function initAnimate() {
                    function animate() {
                        requestAnimationFrame(animate);
                        controls.update();
                        renderer.render(scene, camera);
                    }
                    animate();
                }

                // Handle .blend or direct warning / info for non-web 3D source files
                if (modelUrl.toLowerCase().endsWith('.blend')) {
                    showViewerError('File .blend adalah format proyek native Blender dan tidak dapat dirender langsung oleh browser. Silakan download file atau upload versi .glb / .obj.', modelUrl);
                } else if (modelUrl.toLowerCase().endsWith('.glb') || modelUrl.toLowerCase().endsWith('.gltf') || modelUrl.toLowerCase().includes('glb')) {
                    const loader = new THREE.GLTFLoader();
                    loader.load(modelUrl, function (gltf) {
                        loading.style.display = 'none';
                        const object = gltf.scene || gltf.scenes[0];
                        
                        const box = new THREE.Box3().setFromObject(object);
                        const center = box.getCenter(new THREE.Vector3());
                        
                        object.position.x -= center.x;
                        object.position.y -= center.y;
                        object.position.z -= center.z;

                        scene.add(object);
                        initAnimate();
                    }, undefined, function (error) {
                        console.error('GLTFLoader error:', error);
                        // If GLTFLoader fails on .blend URL (e.g. if blender cli didn't run or file is raw blend), fallback to showing friendly message with download
                        if (modelUrl.toLowerCase().endsWith('.blend') || modelUrl.toLowerCase().includes('.blend')) {
                            showViewerError('File .blend tersimpan sebagai sumber. Mohon upload versi .glb atau .obj untuk preview 3D interaktif.', modelUrl);
                        } else {
                            showViewerError('Gagal memproses file GLB/GLTF. Pastikan file valid.', modelUrl);
                        }
                    });
                } else if (modelUrl.toLowerCase().endsWith('.stl') || modelUrl.toLowerCase().includes('stl')) {
                    const loader = new THREE.STLLoader();
                    loader.load(modelUrl, function (geometry) {
                        loading.style.display = 'none';
                        geometry.computeVertexNormals();
                        const material = new THREE.MeshStandardMaterial({
                            color: 0xcccccc,
                            roughness: 0.4,
                            metalness: 0.2
                        });
                        const mesh = new THREE.Mesh(geometry, material);
                        
                        geometry.computeBoundingBox();
                        const center = geometry.boundingBox.getCenter(new THREE.Vector3());
                        mesh.position.sub(center);

                        scene.add(mesh);
                        initAnimate();
                    }, undefined, function (error) {
                        console.error('STLLoader error:', error);
                        showViewerError('Gagal memproses file STL.', modelUrl);
                    });
                } else {
                    const loader = new THREE.OBJLoader();
                    loader.load(modelUrl, function (object) {
                        loading.style.display = 'none';
                        object.traverse(function (child) {
                            if (child.isMesh) {
                                child.material = new THREE.MeshStandardMaterial({
                                    color: 0xcccccc,
                                    roughness: 0.4,
                                    metalness: 0.2
                                });
                            }
                        });
                        
                        const box = new THREE.Box3().setFromObject(object);
                        const center = box.getCenter(new THREE.Vector3());
                        
                        object.position.x -= center.x;
                        object.position.y -= center.y;
                        object.position.z -= center.z;

                        scene.add(object);
                        initAnimate();
                    }, undefined, function (error) {
                        console.error('OBJLoader error:', error);
                        showViewerError('Gagal memproses file OBJ.', modelUrl);
                    });
                }

                function showViewerError(message, downloadUrl) {
                    loading.innerHTML = '<div class="absolute inset-0 bg-darkBg/95 backdrop-blur-md flex items-center justify-center z-20 p-6 text-center"><div class="max-w-md bg-cardBg border border-cardBorder rounded-2xl p-6 shadow-2xl"><svg class="w-10 h-10 mx-auto text-accentRed mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.56c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg><h3 class="text-white font-semibold text-sm mb-1">Gagal Memuat Model 3D</h3><p data-message class="text-gray-400 text-xs mb-4"></p>' + (downloadUrl ? '<a data-download download class="inline-flex items-center space-x-2 px-4 py-2 bg-accentRed text-white text-xs font-semibold rounded-xl hover:bg-red-700 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg><span>Download File Asli (.blend / .obj / .glb)</span></a>' : '') + '</div></div>';
                    // Nilai dinamis dimasukkan lewat properti DOM, bukan dirangkai sebagai HTML
                    loading.querySelector('[data-message]').textContent = message;
                    const link = loading.querySelector('[data-download]');
                    if (link) link.href = downloadUrl;
                }

                function centerAndScaleModel(object) {
                    const box = new THREE.Box3().setFromObject(object);
                    const center = box.getCenter(new THREE.Vector3());
                    const size = box.getSize(new THREE.Vector3());

                    const maxDim = Math.max(size.x, size.y, size.z);
                    if (maxDim > 0) {
                        const scaleFactor = 4 / maxDim;
                        object.scale.set(scaleFactor, scaleFactor, scaleFactor);
                    }

                    const boxScaled = new THREE.Box3().setFromObject(object);
                    const centerScaled = boxScaled.getCenter(new THREE.Vector3());
                    object.position.x -= centerScaled.x;
                    object.position.y -= centerScaled.y - (size.y * object.scale.y / 2);
                    object.position.z -= centerScaled.z;

                    scene.add(object);
                    loading.style.display = 'none';
                }
            </script>
            </template>
            <script>
                // Three.js dan model baru diunduh setelah tombol ditekan
                document.getElementById('three-start').addEventListener('click', async e => {
                    e.target.remove();
                    const status = document.getElementById('three-loading');
                    status.hidden = false;
                    for (const old of document.getElementById('three-code').content.querySelectorAll('script')) {
                        const s = document.createElement('script');
                        for (const a of old.attributes) s.setAttribute(a.name, a.value);
                        s.textContent = old.textContent;
                        const done = old.src && new Promise((ok, no) => { s.onload = ok; s.onerror = no; });
                        document.body.appendChild(s);
                        try { await done; } catch (err) { status.textContent = 'Gagal memuat penampil 3D. Muat ulang halaman.'; return; }
                    }
                }, { once: true });
            </script>
            @endif

            <div class="bg-cardBg border border-cardBorder rounded-2xl p-8 space-y-4">
                <h3 class="text-xl font-bold text-white border-b border-cardBorder pb-3">{{ __('portfolio.page_013') }}</h3>
                <div class="text-gray-300 leading-relaxed space-y-4 text-base">
                    <p class="[overflow-wrap:anywhere]">{{ $project->description }}</p>
                </div>
            </div>

            @if(!empty($project->pdf_file))
            @php
                $resolvedPdfUrl = str_starts_with($project->pdf_file, 'http') ? $project->pdf_file : asset('storage/' . ltrim($project->pdf_file, '/'));
            @endphp
            <div class="space-y-4 pt-6" id="magazine-flipbook-section">
                <h3 class="text-2xl font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-book-open text-accentRed"></i>
                    <span>{{ __('portfolio.page_014') }}</span>
                </h3>
                <div class="relative w-full bg-darkBg border border-cardBorder rounded-3xl overflow-hidden shadow-2xl p-4 sm:p-8 flex flex-col items-center justify-center min-h-[600px]" id="flipbook-container">
                    <div id="flipbook-loading" class="text-gray-400 text-sm flex flex-col items-center space-y-3 py-20">
                        <i class="fa-solid fa-spinner fa-spin text-accentRed text-3xl"></i>
                        <span class="font-semibold text-white">{{ __('portfolio.page_015') }}</span>
                        <span class="text-xs text-gray-500 font-mono break-all max-w-md text-center">{{ $resolvedPdfUrl }}</span>
                    </div>
                    <div id="flipbook-viewport" class="transition-transform duration-200 flex items-center justify-center w-full overflow-hidden py-4" style="min-height: 520px; display: flex;">
                        <div id="book" style="display: none; margin: 0 auto; min-width: 300px; min-height: 400px;"></div>
                    </div>
                    <div id="flipbook-error" class="text-red-400 text-sm py-10 text-center px-4" style="display:none;">
                        <p class="font-bold mb-1 text-base">{{ __('portfolio.page_016') }}</p>
                        <p class="text-xs text-gray-400 font-mono break-all" id="error-url-display"></p>
                    </div>
                </div>

                <!-- Flipbook Controls Toolbar -->
                <div class="bg-cardBorder/30 border border-cardBorder rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="prevPage()" class="px-4 py-2 bg-cardBg border border-cardBorder hover:border-accentRed text-white text-xs font-bold rounded-xl transition">
                            <i class="fa-solid fa-arrow-left mr-1"></i> {{ __('portfolio.page_018') }}
                        </button>
                        <span id="page-info" class="text-xs text-gray-400 font-mono px-2">{{ __('portfolio.page_019') }}</span>
                        <button type="button" onclick="nextPage()" class="px-4 py-2 bg-cardBg border border-cardBorder hover:border-accentRed text-white text-xs font-bold rounded-xl transition">
                            {{ __('portfolio.page_020') }} <i class="fa-solid fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="zoomIn()" class="px-3 py-2 bg-cardBg border border-cardBorder hover:border-accentRed text-white text-xs font-bold rounded-xl transition">
                            <i class="fa-solid fa-magnifying-glass-plus"></i> {{ __('portfolio.page_021') }}
                        </button>
                        <button type="button" onclick="zoomOut()" class="px-3 py-2 bg-cardBg border border-cardBorder hover:border-accentRed text-white text-xs font-bold rounded-xl transition">
                            <i class="fa-solid fa-magnifying-glass-minus"></i> {{ __('portfolio.page_022') }}
                        </button>
                        <button type="button" onclick="toggleFullscreen()" class="px-3 py-2 bg-cardBg border border-cardBorder hover:border-accentRed text-white text-xs font-bold rounded-xl transition">
                            <i class="fa-solid fa-expand"></i> {{ __('portfolio.page_023') }}
                        </button>
                        <a href="{{ $resolvedPdfUrl }}" download class="px-3 py-2 bg-accentRed text-white text-xs font-bold rounded-xl hover:bg-red-700 transition flex items-center space-x-1">
                            <i class="fa-solid fa-download"></i>
                            <span>{{ __('portfolio.page_024') }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" integrity="sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e" crossorigin="anonymous"></script>
            <script src="https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.js" integrity="sha384-L4eWrYFdqQ+LoGA0MMuqLqzV13x7SKkQaqacy4MED8e815dS37tTKlO/6xBEUpZW" crossorigin="anonymous"></script>
            <script>
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('assets/pdfjs/pdf.worker.min.js') }}';
                }

                const magazinePdfUrl = @js($resolvedPdfUrl);
                console.log("Active Magazine PDF URL:", magazinePdfUrl);

                let pageFlipInstance = null;
                let currentScale = 1.0;

                async function initMagazineFlipbook() {
                    const bookElem = document.getElementById('book');
                    const loadingElem = document.getElementById('flipbook-loading');
                    const errorElem = document.getElementById('flipbook-error');
                    const errorUrlDisplay = document.getElementById('error-url-display');

                    if (!magazinePdfUrl) {
                        if (loadingElem) loadingElem.style.display = 'none';
                        if (errorElem) errorElem.style.display = 'block';
                        if (errorUrlDisplay) errorUrlDisplay.innerText = "URL PDF Kosong";
                        return;
                    }

                    try {
                        const loadingTask = pdfjsLib.getDocument({
                            url: magazinePdfUrl,
                            cMapUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/cmaps/',
                            cMapPacked: true,
                        });
                        const pdfDoc = await loadingTask.promise;
                        const totalPages = pdfDoc.numPages;

                        bookElem.innerHTML = '';
                        const isMobile = window.innerWidth < 768;

                        for (let i = 1; i <= totalPages; i++) {
                            const page = await pdfDoc.getPage(i);
                            const viewport = page.getViewport({ scale: 1.5 });

                            const canvas = document.createElement('canvas');
                            const context = canvas.getContext('2d');
                            canvas.height = viewport.height;
                            canvas.width = viewport.width;

                            await page.render({ canvasContext: context, viewport: viewport }).promise;

                            const pageDiv = document.createElement('div');
                            pageDiv.className = 'page bg-white shadow-xl overflow-hidden flex items-center justify-center';
                            // Set explicit width and height on pageDiv so StPageFlip can measure them correctly
                            pageDiv.style.width = viewport.width + 'px';
                            pageDiv.style.height = viewport.height + 'px';
                            pageDiv.appendChild(canvas);
                            bookElem.appendChild(pageDiv);
                        }

                        if (loadingElem) loadingElem.style.display = 'none';
                        bookElem.style.display = 'block';

                        // Calculate aspect ratio or provide flexible dimensions based on first rendered page
                        const firstPageSample = bookElem.querySelector('.page canvas');
                        const pWidth = firstPageSample ? firstPageSample.width / 1.5 : (isMobile ? 320 : 450);
                        const pHeight = firstPageSample ? firstPageSample.height / 1.5 : (isMobile ? 450 : 620);

                        pageFlipInstance = new St.PageFlip(bookElem, {
                            width: Math.round(pWidth),
                            height: Math.round(pHeight),
                            size: 'fixed',
                            minWidth: 200,
                            maxWidth: 1000,
                            minHeight: 300,
                            maxHeight: 1200,
                            maxShadowOpacity: 0.5,
                            showCover: true,
                            mobileScrollSupport: true
                        });

                        pageFlipInstance.loadFromHTML(bookElem.querySelectorAll('.page'));

                        pageFlipInstance.on('flip', (e) => {
                            const info = document.getElementById('page-info');
                            if (info) info.innerText = `Halaman ${e.data + 1} dari ${totalPages}`;
                        });

                        const info = document.getElementById('page-info');
                        if (info) info.innerText = `Halaman 1 dari ${totalPages}`;

                    } catch (err) {
                        console.error('Flipbook load error:', err);
                        if (loadingElem) loadingElem.style.display = 'none';
                        if (errorElem) errorElem.style.display = 'block';
                        if (errorUrlDisplay) errorUrlDisplay.innerText = "URL: " + magazinePdfUrl + " | Error: " + err.message;
                    }
                }

                function nextPage() {
                    if (pageFlipInstance) pageFlipInstance.flipNext();
                }

                function prevPage() {
                    if (pageFlipInstance) pageFlipInstance.flipPrev();
                }

                function zoomIn() {
                    currentScale += 0.2;
                    const viewport = document.getElementById('flipbook-viewport');
                    if (viewport) viewport.style.transform = `scale(${currentScale})`;
                }

                function zoomOut() {
                    if (currentScale > 0.6) {
                        currentScale -= 0.2;
                        const viewport = document.getElementById('flipbook-viewport');
                        if (viewport) viewport.style.transform = `scale(${currentScale})`;
                    }
                }

                function toggleFullscreen() {
                    const container = document.getElementById('magazine-flipbook-section');
                    if (!document.fullscreenElement && container) {
                        container.requestFullscreen().catch(err => {
                            console.error('Fullscreen error:', err);
                        });
                    } else if (document.fullscreenElement) {
                        document.exitFullscreen();
                    }
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initMagazineFlipbook);
                } else {
                    initMagazineFlipbook();
                }
            </script>
            @endif

            <div class="pt-8 text-center">
                <a href="/" class="inline-flex items-center space-x-2 bg-accentRed hover:bg-accentRedHover text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-accentRed/30 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>{{ __('portfolio.page_025') }}</span>
                </a>
            </div>
        </div>
    </main>

</body>
</html>
