@extends('admin.layouts.app')

@section('content')
<div class="admin-dashboard">
    @include('admin.assets._styles')


    <div class="admin-container">
        <!-- Hero Section -->
        <div class="admin-hero">
            <div>
                <div class="admin-badge">
                    <span class="admin-badge-dot"></span>
                    Asset Management Center
                </div>
                <h1 class="admin-title">Dashboard & Assets</h1>
                <p class="admin-subtitle">Manage and publish all portfolio media assets across 8 categories.</p>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Assets</div>
                <div class="stat-value">{{ $stats['total'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">3D Design</div>
                <div class="stat-value">{{ $stats['3d'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Images</div>
                <div class="stat-value">{{ $stats['image'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Videos</div>
                <div class="stat-value">{{ $stats['video'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Figma</div>
                <div class="stat-value">{{ $stats['figma'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Canva</div>
                <div class="stat-value">{{ $stats['canva'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Magazines</div>
                <div class="stat-value">{{ $stats['magazine'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Certificates</div>
                <div class="stat-value">{{ $stats['certificate'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Websites</div>
                <div class="stat-value">{{ $stats['website'] }}</div>
            </div>
        </div>

        <!-- Quick Upload Section -->
        <div style="margin-bottom: 3rem;">
            <div class="section-header">
                <span>Quick Upload / Add Asset</span>
            </div>
            <div class="quick-upload-grid">
                <button type="button" class="quick-btn" onclick="openModal('modal-3d')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    + Add 3D
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-image')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    + Add Image
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-video')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    + Add Video
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-figma')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    + Add Figma
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-canva')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    + Add Canva
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-magazine')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    + Add Magazine
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-certificate')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                    + Add Cert
                </button>
                <button type="button" class="quick-btn" onclick="openModal('modal-website')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h18M12 3a9 9 0 100 18 9 9 0 000-18zm0 0c-5 5-5 13 0 18 5-5 5-13 0-18z"/></svg>
                    + Add Website
                </button>
            </div>
        </div>

        <!-- Recent Assets & Filter -->
        <div>
            <div class="section-header">
                <span>Recent Assets & Gallery</span>
            </div>
            
            <div class="filter-bar">
                @foreach(['all' => 'All Assets', '3d' => '3D Design', 'image' => 'Images', 'video' => 'Videos', 'figma' => 'Figma', 'canva' => 'Canva', 'magazine' => 'Magazines', 'certificate' => 'Certificates', 'website' => 'Websites'] as $key => $label)
                    <button type="button" class="filter-btn" data-filter="{{ $key }}" onclick="filterAssets('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>
            <p id="assets-empty" hidden>Belum ada aset di kategori ini.</p>

            <div class="assets-grid">
                @include('admin.assets._cards')

            </div>
        </div>
    </div>

    <div id="modal-3d" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah 3D Design">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah 3D Design</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-3d')">&times;</button>
            </div>
            @include('admin.forms.project', ['category' => '3D Design'])
        </div>
    </div>

    <div id="modal-image" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Image">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Image</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-image')">&times;</button>
            </div>
            @include('admin.forms.project', ['category' => 'Graphic Design'])
        </div>
    </div>

    <div id="modal-video" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Video">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Video</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-video')">&times;</button>
            </div>
            @include('admin.forms.project', ['category' => 'Animation'])
        </div>
    </div>

    <div id="modal-figma" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Figma">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Figma</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-figma')">&times;</button>
            </div>
            @include('admin.forms.project', ['category' => 'UI/UX Design'])
        </div>
    </div>

    <div id="modal-canva" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Canva">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Canva</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-canva')">&times;</button>
            </div>
            @include('admin.forms.project', ['category' => 'Canva'])
        </div>
    </div>

    <div id="modal-magazine" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Magazine">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Magazine</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-magazine')">&times;</button>
            </div>
            @include('admin.forms.magazine')
        </div>
    </div>

    <div id="modal-certificate" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Certificate">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Certificate</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-certificate')">&times;</button>
            </div>
            @include('admin.forms.certificate')
        </div>
    </div>

    <div id="modal-website" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah Website">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Website</h3>
                <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-website')">&times;</button>
            </div>
            @include('admin.forms.website')
        </div>
    </div>

    <script>
    @include('admin.assets._modal-js')
    function filterAssets(type) {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.toggle('active', b.dataset.filter === type));
            let shown = 0;
            document.querySelectorAll('.asset-card').forEach(card => {
                const match = type === 'all' || card.dataset.type === type;
                card.style.display = match ? 'flex' : 'none';
                shown += match;
            });
            document.getElementById('assets-empty').hidden = shown > 0;
            const url = new URL(location.href);
            url.searchParams.delete('add');
            type === 'all' ? url.searchParams.delete('filter') : url.searchParams.set('filter', type);
            history.replaceState(null, '', url);
        }
        (() => {
            const query = new URLSearchParams(location.search);
            const filter = query.get('filter'), add = query.get('add');
            filterAssets(document.querySelector(`.filter-btn[data-filter="${CSS.escape(filter || 'all')}"]`) ? filter || 'all' : 'all');
            if (add && document.getElementById('modal-' + add)) openModal('modal-' + add);
        })();
    </script>
    @include('admin.assets._pdf')

</div>
@endsection
