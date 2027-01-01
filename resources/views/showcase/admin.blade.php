@extends('admin.layouts.app')

@section('content')
<style>.ws{max-width:760px;margin:2rem auto;padding:0 1rem;color:var(--t-tx-eee,#eee)}.ws li button:not(.af-btn),.ws .btn{background:#e50914;color:#fff;border:0;border-radius:8px;padding:.5rem 1rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}.ws a:not(.btn):not(.af-btn){color:var(--t-tx-ff6b6b,#ff6b6b)}.ws li form{margin:0}.ws li button:disabled{opacity:.6;cursor:wait}.ws li{display:flex;gap:1rem;align-items:center;flex-wrap:wrap;padding:.75rem 0;border-bottom:1px solid var(--t-bd-333,#333)}</style>
<div class="ws">
    <p><a href="{{ route('admin.dashboard') }}">← Dashboard</a> · <a href="{{ route('showcase.index') }}" target="_blank">Halaman publik</a></p>
    @if ($edit)
        <h2 id="form">Edit website</h2>
        <div class="ad-card">@include('admin.forms.website', ['site' => $edit])</div>
    @else
        <p id="form"><a class="btn" href="{{ route('admin.dashboard', ['add' => 'website']) }}">+ Tambah Website</a></p>
    @endif
    <ul style="list-style:none;padding:0">
        @foreach ($sites as $site)
            <li>
                <div style="width:220px;max-width:100%">@include('showcase._preview', ['site' => $site])</div>
                <span style="flex:1;min-width:180px">{{ $site->title }} <small>({{ $site->is_published ? 'Publik' : 'Draft' }})</small></span>
                <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer">Visit Website</a>
                <form method="POST" action="{{ route('admin.showcase.toggle', $site) }}">@csrf @method('PATCH') <button>{{ $site->is_published ? 'Jadikan Draft' : 'Publikasikan' }}</button></form>
                <a href="{{ route('admin.showcase.index', ['edit' => $site->id]) }}#form">Edit</a>
                <form method="POST" action="{{ route('admin.showcase.refresh', $site) }}">@csrf <button>Cek Ulang Preview</button></form>
                <form method="POST" action="{{ route('admin.showcase.destroy', $site) }}" onsubmit="return confirm('Hapus website ini beserta thumbnailnya?')">@csrf @method('DELETE') <button>Hapus</button></form>
            </li>
        @endforeach
    </ul>
</div>
@endsection
