@props(['src', 'title', 'label' => 'Live Preview'])
<div {{ $attributes->merge(['class' => 'le']) }} data-src="{{ $src }}" data-title="{{ $title }}">
    <button type="button" class="le-btn">{{ $label }}</button>
</div>
@once
<style>.le{position:relative;width:100%;aspect-ratio:16/10;display:grid;place-items:center;background:var(--t-bg-0b0b0f,#0b0b0f);border:1px solid var(--t-bd-23232c,#23232c);border-radius:16px;overflow:hidden}.le iframe{position:absolute;inset:0;width:100%;height:100%;border:0;background:#fff}.le-btn{min-height:44px;padding:0 1.25rem;border:0;border-radius:10px;background:#e50914;color:#fff;font-weight:700;cursor:pointer}</style>
<script>
document.addEventListener('click', e => {
    const b = e.target.closest('.le-btn'); if (!b) return;
    const box = b.parentElement, f = document.createElement('iframe');
    f.title = box.dataset.title; f.allowFullscreen = true; f.referrerPolicy = 'no-referrer';
    f.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups');
    f.src = box.dataset.src; b.replaceWith(f);
});
</script>
@endonce
