{{-- $type: image|video, $slides: [url, ...] --}}
<section class="pg" data-type="{{ $type }}">
    <h3>{{ $type === 'image' ? (app()->getLocale() === 'id' ? 'Galeri Gambar' : 'Image Gallery') : (app()->getLocale() === 'id' ? 'Galeri Video' : 'Video Gallery') }}</h3>
    <div class="pg-stage">
        @if($type === 'image')
            <button type="button" class="pg-zoom" aria-label="{{ app()->getLocale() === 'id' ? 'Perbesar gambar' : 'Enlarge image' }}"><img class="pg-main" src="{{ $slides[0] }}" alt="{{ $title }}"></button>
        @else
            <video class="pg-main" src="{{ $slides[0] }}" controls playsinline preload="metadata"></video>
        @endif
    </div>
    @if(count($slides) > 1)
        <div class="pg-thumbs">
            @foreach($slides as $slide)
                <button type="button" data-src="{{ $slide }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $title }} {{ $loop->iteration }}">
                    @if($type === 'image')
                        <img src="{{ $slide }}" alt="" loading="lazy" decoding="async">
                    @else
                        <video src="{{ $slide }}#t=0.1" muted playsinline preload="metadata" tabindex="-1"></video><i aria-hidden="true">▶</i>
                    @endif
                </button>
            @endforeach
        </div>
    @endif
    @if($type === 'image')
        <dialog class="pg-box"><form method="dialog"><button aria-label="{{ app()->getLocale() === 'id' ? 'Tutup' : 'Close' }}">✕</button></form><img alt="{{ $title }}"></dialog>
    @endif
</section>
@once
<style>
    .pg{min-width:0;margin:2rem 0}.pg h3{color:var(--t-tx-fff,#fff);font-size:1.5rem;font-weight:700;margin:0 0 1rem}
    .pg-stage{aspect-ratio:4/3;max-height:80vh;width:100%;border:1px solid var(--t-bd-23232c,#23232c);border-radius:20px;overflow:hidden;background:var(--t-bg-0b0a12,#0b0a12)}
    .pg-zoom{display:block;width:100%;height:100%;cursor:zoom-in}
    .pg-main{display:block;width:100%;height:100%;object-fit:contain}
    .pg-thumbs{display:flex;gap:.6rem;overflow-x:auto;padding:.75rem 2px}
    .pg-thumbs button{position:relative;flex:0 0 96px;height:72px;border:2px solid transparent;border-radius:10px;overflow:hidden;background:#000;opacity:.6;cursor:pointer}
    .pg-thumbs button[aria-current=true]{border-color:#ff1736;opacity:1}
    .pg-thumbs img,.pg-thumbs video{width:100%;height:100%;object-fit:cover;pointer-events:none}
    .pg-thumbs i{position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-style:normal;text-shadow:0 0 6px #000}
    .pg-box{margin:auto;padding:0;border:0;background:transparent;max-width:96vw;max-height:96vh;overflow:hidden}
    .pg-box::backdrop{background:rgba(0,0,0,.92)}.pg-box img{display:block;max-width:96vw;max-height:92vh}
    .pg-box button{position:fixed;top:12px;right:12px;width:44px;height:44px;border-radius:50%;background:#000a;color:#fff;cursor:pointer}
</style>
<script>
document.addEventListener('click', e => {
    const gallery = e.target.closest('.pg');
    if (!gallery) return;
    const main = gallery.querySelector('.pg-main'), thumb = e.target.closest('.pg-thumbs button'), box = gallery.querySelector('.pg-box');
    if (thumb) {
        gallery.querySelectorAll('.pg-thumbs button').forEach(b => b.setAttribute('aria-current', b === thumb));
        main.pause?.();
        main.src = thumb.dataset.src;
    } else if (e.target.closest('.pg-zoom')) {
        box.querySelector('img').src = main.src;
        box.showModal();
    } else if (e.target === box) box.close();
});
</script>
@endonce
