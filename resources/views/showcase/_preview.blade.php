@php($thumb = $site->thumbnail ? ($site->thumbnail->path === null ? route('drive.file', $site->thumbnail) : $site->thumbnail->url) : null)
<div class="wp">
    <span>{{ parse_url($site->url, PHP_URL_HOST) }}</span>
    @if ($thumb)<img src="{{ $thumb }}" alt="{{ $site->title }}" loading="lazy" decoding="async" onerror="this.remove()">@endif
</div>
@once
<style>.wp{position:relative;aspect-ratio:16/9;overflow:hidden;display:grid;place-items:center;padding:1rem;background:var(--t-bg-12121c,#12121c);color:var(--t-tx-9ca3af,#9ca3af);font-size:13px;text-align:center;overflow-wrap:anywhere}.wp img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;transition:transform .7s}.pcard:hover .wp img{transform:scale(1.1)}</style>
@endonce
