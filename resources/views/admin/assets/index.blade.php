@extends('admin.layouts.app')
@section('title', $title)

@section('content')
<div class="admin-dashboard">
    @include('admin.assets._styles')
    <style>
        .list-head{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;margin-bottom:1.5rem}
        .list-tools{display:flex;flex-wrap:wrap;gap:.75rem;margin-bottom:1.5rem}
        .list-tools input,.list-tools select{min-height:40px;padding:0 .85rem;background:var(--t-bg-09090d,#09090d);border:1px solid var(--t-bd-25252d,#25252d);border-radius:8px;color:var(--t-tx-fff,#fff);font:inherit}
        .list-tools input{flex:1;min-width:180px}
        .list-empty{padding:3rem 1rem;text-align:center;border:1px dashed var(--t-bd-2c2c36,#2c2c36);border-radius:12px;color:var(--t-tx-8b8b94,#8b8b94)}
        [hidden]{display:none!important}
    </style>

    <div class="admin-container">
        <div class="list-head">
            <h1 class="admin-title">{{ $title }} <small style="font-size:1rem;color:var(--t-tx-8b8b94,#8b8b94)">{{ $count }}</small></h1>
            @if ($type !== 'other')
                <button type="button" class="filter-btn active" onclick="openModal('modal-add')">+ Tambah {{ $title }}</button>
            @endif
        </div>

        @if ($count)
            <div class="list-tools">
                <input type="search" id="q" placeholder="Cari aset…" aria-label="Cari aset">
                @if ($hasStatus)
                    <select id="status" aria-label="Filter status">
                        <option value="">Semua status</option><option>Published</option><option>Draft</option>
                    </select>
                @endif
            </div>
            <div class="assets-grid">@include('admin.assets._cards')</div>
            <p class="list-empty" id="no-match" hidden>Tidak ada aset yang cocok dengan pencarian.</p>
        @else
            <div class="list-empty">
                <p>Belum ada aset di {{ $title }}.</p>
                @if ($type !== 'other')
                    <button type="button" class="filter-btn" onclick="openModal('modal-add')">Tambah aset pertama</button>
                @endif
            </div>
        @endif
    </div>

    @if ($type !== 'other')
        <div id="modal-add" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah {{ $title }}">
            <div class="modal-box">
                <div class="modal-header">
                    <h3 class="modal-title">Tambah {{ $title }}</h3>
                    <button type="button" class="modal-close" aria-label="Tutup" onclick="closeModal('modal-add')">&times;</button>
                </div>
                @include($category ? 'admin.forms.project' : 'admin.forms.' . $type, $category ? ['category' => $category] : [])
            </div>
        </div>
    @endif

    <script>
@include('admin.assets._modal-js')
    (() => {
        const q = document.getElementById('q'), status = document.getElementById('status');
        const apply = () => {
            let shown = 0;
            document.querySelectorAll('.asset-card').forEach(card => {
                const ok = card.dataset.q.toLowerCase().includes(q.value.trim().toLowerCase())
                    && (!status?.value || card.dataset.status === status.value);
                card.hidden = !ok;
                shown += ok;
            });
            document.getElementById('no-match').hidden = shown > 0;
        };
        q?.addEventListener('input', apply);
        status?.addEventListener('change', apply);
    })();
    </script>
    @include('admin.assets._pdf')
</div>
@endsection
