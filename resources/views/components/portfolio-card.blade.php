@props(['href', 'title', 'category', 'image' => null, 'text' => null, 'views' => 0, 'label' => null])
@php($excerpt = \Illuminate\Support\Str::limit(html_entity_decode(strip_tags(\Illuminate\Support\Str::markdown((string) $text, ['html_input' => 'strip']))), 140))
<div {{ $attributes->merge(['class' => 'pc']) }}>
    <div class="pc-media">
        <span class="pc-ph">{{ $category }}</span>
        @if ($image)
            <img src="{{ $image }}" alt="{{ $title }}" loading="lazy" decoding="async" onerror="this.remove()">
        @else
            {{ $slot }}
        @endif
        <span class="pc-badge">{{ $category }}</span>
    </div>
    <div class="pc-body">
        <h3><a href="{{ $href }}">{{ $title }}</a></h3>
        <p>{{ $excerpt }}</p>
        <span class="pc-views">&#128065; {{ $views }} views</span>
        <span class="pc-btn">{{ $label ?? __('portfolio.content_087') }} &rarr;</span>
    </div>
</div>
@once
<style>
.pc{position:relative;display:flex;flex-direction:column;overflow:hidden;background:var(--t-bg-0b0a12,#0b0a12);border:1px solid var(--t-bd-23232c,#23232c);border-radius:24px;text-align:left;transition:transform .5s,border-color .5s}
.pc[hidden]{display:none}.pc:hover,.pc:focus-within{transform:translateY(-8px);border-color:#ff1736}
.pc-media{position:relative;aspect-ratio:16/9;overflow:hidden;background:var(--t-bg-12121c,#12121c);display:grid;place-items:center}
.pc-media>img,.pc-pdf{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;transition:transform .7s}
.pc-pdf{display:flex;align-items:center;justify-content:center;background:var(--t-bg-12121c,#12121c)}.pc-pdf canvas{max-width:100%;max-height:100%}
.pc:hover .pc-media>img,.pc:hover .pc-pdf{transform:scale(1.1)}
.pc-ph{color:var(--t-tx-6b7280,#6b7280);font:12px monospace}
.pc-badge{position:absolute;top:1rem;left:1rem;max-width:calc(100% - 2rem);padding:.35rem 1rem;border:1px solid var(--t-bd-23232c,#23232c);border-radius:99px;background:var(--t-bg-rgba-5-3-8-p9,rgba(5,3,8,.9));color:var(--t-tx-ff1736,#ff1736);font:700 12px monospace}
.pc-body{flex:1;display:flex;flex-direction:column;padding:1.75rem}
.pc h3{margin:0;color:var(--t-tx-fff,#fff);font-size:1.25rem;font-weight:700;overflow-wrap:anywhere}.pc:hover h3{color:var(--t-tx-ff1736,#ff1736)}
.pc h3 a{color:inherit;text-decoration:none}.pc h3 a::after{content:'';position:absolute;inset:0;z-index:30}
.pc p{margin:.75rem 0 1.25rem;min-height:4.5em;color:var(--t-tx-9ca3af,#9ca3af);font-size:.875rem;line-height:1.5;overflow-wrap:anywhere}
.pc-views{margin-top:auto;color:var(--t-tx-6b7280,#6b7280);font:12px monospace}
.pc-btn{margin-top:1rem;padding:.7rem;border-radius:12px;background:rgba(255,23,54,.1);color:var(--t-tx-ff1736,#ff1736);text-align:center;text-transform:uppercase;font:700 12px monospace;transition:background .3s,color .3s}
.pc:hover .pc-btn{background:#ff1736;color:#fff}
@media (prefers-reduced-motion:reduce){.pc,.pc *{transition:none!important}}
</style>
@endonce
