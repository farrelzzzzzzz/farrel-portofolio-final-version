@forelse($items as $item)
    <li data-id="{{ $item->id }}">
        @if($type === 'image')
            <img src="{{ $item->url($project) }}" alt="" loading="lazy">
        @else
            <video src="{{ $item->url($project) }}" controls preload="metadata" playsinline></video>
        @endif
        <span>{{ $loop->iteration }}. {{ $item->name }}</span>
        <div>
            <button type="button" data-act="up" aria-label="Naikkan urutan" @disabled($loop->first)>↑</button>
            <button type="button" data-act="down" aria-label="Turunkan urutan" @disabled($loop->last)>↓</button>
            <button type="button" data-act="replace">Ganti</button>
            <button type="button" data-act="delete">Hapus</button>
        </div>
    </li>
@empty
    <li class="mg-empty">Belum ada {{ $type === 'image' ? 'gambar' : 'video' }} tambahan.</li>
@endforelse
