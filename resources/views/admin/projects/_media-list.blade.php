@php
    $column = $type === 'image' ? 'thumbnail' : 'video_file';
    $main = $project->{$column};
    $primaryLabel = $type === 'image' ? 'Cover' : 'Utama';
@endphp
@if($main)
    <li data-primary>
        @if($type === 'image')
            <img src="{{ $main }}" alt="" loading="lazy">
        @else
            <video src="{{ $main }}" controls preload="metadata" playsinline></video>
        @endif
        <strong>★ {{ $primaryLabel }}</strong>
        <div>
            <button type="button" data-act="replace">Ganti</button>
            <button type="button" data-act="delete" @disabled($items->isEmpty())>Hapus</button>
        </div>
    </li>
@endif
@forelse($items as $item)
    <li data-id="{{ $item->id }}">
        @if($type === 'image')
            <img src="{{ $item->url($project) }}" alt="" loading="lazy">
        @else
            <video src="{{ $item->url($project) }}" controls preload="metadata" playsinline></video>
        @endif
        <span>{{ $loop->iteration + ($main ? 1 : 0) }}. {{ $item->name }}</span>
        <div>
            <button type="button" data-act="up" aria-label="Naikkan urutan" @disabled($loop->first)>↑</button>
            <button type="button" data-act="down" aria-label="Turunkan urutan" @disabled($loop->last)>↓</button>
            <button type="button" data-act="primary">Jadikan {{ strtolower($primaryLabel) }}</button>
            <button type="button" data-act="replace">Ganti</button>
            <button type="button" data-act="delete">Hapus</button>
        </div>
    </li>
@empty
    @unless($main)<li class="mg-empty">Belum ada {{ $type === 'image' ? 'gambar' : 'video' }}.</li>@endunless
@endforelse
