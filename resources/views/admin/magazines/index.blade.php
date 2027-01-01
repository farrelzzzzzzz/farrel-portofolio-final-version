@extends('admin.layouts.app')

@section('content')
<div class="ad-page">
    <h1>Magazines</h1>
    <p><a class="af-btn af-primary" href="{{ route('admin.dashboard', ['add' => 'magazine']) }}">+ Tambah Magazine</a></p>
    <div class="ad-card">
        @forelse($magazines as $magazine)
            <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;padding:.75rem 0;border-bottom:1px solid var(--t-bd-23232c,#23232c)">
                <div style="flex:1;min-width:180px;overflow-wrap:anywhere">
                    <strong style="color:var(--t-tx-fff,#fff)">{{ $magazine->title }}</strong>
                    <div class="af-hint">{{ Str::limit($magazine->description, 100) }}</div>
                </div>
                <a class="af-btn" href="{{ route('magazine.show', $magazine) }}" target="_blank">View</a>
                <a class="af-btn" href="{{ route('admin.magazines.edit', $magazine) }}">Edit</a>
                <form action="{{ route('admin.magazines.destroy', $magazine) }}" method="POST" style="margin:0" onsubmit="return confirm('Hapus majalah ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="af-btn">Delete</button>
                </form>
            </div>
        @empty
            <p>Belum ada majalah.</p>
        @endforelse
    </div>
</div>
@endsection
