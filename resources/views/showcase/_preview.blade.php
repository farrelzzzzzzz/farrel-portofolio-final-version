@php($blocked = $site->embeddable === false)
<div class="lp">
    <div class="lp-bar"><i></i><i></i><i></i><span>{{ parse_url($site->url, PHP_URL_HOST) }}</span>@unless ($blocked)<b>LIVE</b>@endunless</div>
    <div class="lp-box">
        <div class="lp-msg" @unless ($blocked) hidden @endunless>
            <p>Website tidak mengizinkan live preview</p>
            <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer">Visit Website</a>
        </div>
        @unless ($blocked)
            <iframe data-src="{{ $site->url }}" title="Live preview {{ $site->title }}" loading="lazy" sandbox="allow-scripts allow-same-origin" referrerpolicy="no-referrer" tabindex="-1"></iframe>
        @endunless
    </div>
    @unless ($blocked)<small>Preview kosong? Situs mungkin membatasi embed. Buka lewat Visit Website.</small>@endunless
</div>
@once
<style>
.lp{width:100%;background:#12121c;color:#d1d5db}.lp-bar{display:flex;align-items:center;gap:5px;padding:7px 10px;font-size:11px}
.lp-bar i{width:8px;height:8px;border-radius:50%;background:#555}.lp-bar span{flex:1;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}.lp-bar b{color:#4ade80}
.lp-box{position:relative;aspect-ratio:16/10;overflow:hidden;background:#1c1c26}
.lp-box iframe{position:absolute;top:0;left:0;width:1280px;height:800px;border:0;background:#fff;transform-origin:0 0;pointer-events:none}
.lp-msg{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:1rem;font-size:13px}
.lp-msg[hidden]{display:none}.lp>small{display:block;padding:5px 10px;font-size:10px;opacity:.6}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const load = f => {
        // Halaman https tidak boleh memuat iframe http (mixed content)
        if (location.protocol === 'https:' && f.dataset.src.startsWith('http:')) {
            f.parentElement.querySelector('.lp-msg').hidden = false;
            f.remove();
        } else f.src = f.dataset.src;
    };
    const seen = new IntersectionObserver(list => list.forEach(e => {
        if (e.isIntersecting) { seen.unobserve(e.target); load(e.target.querySelector('iframe')); }
    }), { rootMargin: '100px' });
    const fit = new ResizeObserver(list => list.forEach(e => {
        const f = e.target.querySelector('iframe');
        if (f) f.style.transform = `scale(${e.contentRect.width / 1280})`;
    }));
    document.querySelectorAll('.lp-box').forEach(b => {
        if (b.querySelector('iframe')) { fit.observe(b); seen.observe(b); }
    });
});
</script>
@endonce
