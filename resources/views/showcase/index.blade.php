<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">@include('partials.favicon')@include('partials.theme')<meta name="viewport" content="width=device-width,initial-scale=1">@include('partials.seo', ['title' => __('portfolio.page_046').' — Farrel Balapradhana', 'description' => __('portfolio.seo_showcase_desc'), 'path' => '/web-showcase'])
<style>
*{box-sizing:border-box}body{margin:0;background:var(--t-bg-030305,#030305);color:var(--t-tx-f3f4f6,#f3f4f6);font-family:'Instrument Sans',system-ui,sans-serif}a{color:var(--t-tx-ff1736,#ff1736)}
main{max-width:1180px;margin:auto;padding:4rem 1rem 3rem}h1{margin:1rem 0 1.5rem;font-size:clamp(1.7rem,5vw,2.6rem)}
.chips{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.5rem}
.chip{background:var(--t-bg-09090e,#09090e);color:var(--t-tx-9ca3af,#9ca3af);border:1px solid var(--t-bd-1b1b29,#1b1b29);border-radius:99px;padding:.45rem 1rem;cursor:pointer;font:inherit}
.chip[aria-pressed=true]{background:#ff1736;border-color:#ff1736;color:#fff}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:1.5rem}
article{position:relative;background:var(--t-bg-09090e,#09090e);border:1px solid var(--t-bd-1b1b29,#1b1b29);border-radius:16px;overflow:hidden;transition:transform .25s,border-color .25s,box-shadow .25s}
article[hidden]{display:none}
article:hover,article:focus-within{transform:translateY(-4px);border-color:#ff1736;box-shadow:0 12px 32px rgba(255,23,54,.14)}
.thumb{position:relative;aspect-ratio:16/10;overflow:hidden;background:var(--t-bg-12121c,#12121c)}
.thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top;transition:opacity .3s}
.thumb img.icon{object-fit:contain;object-position:center;padding:22%}
.fb{position:absolute;inset:0;display:grid;place-content:center;justify-items:center;gap:.4rem;color:var(--t-tx-6b7280,#6b7280);font-size:.8rem}.fb b{font-size:3rem;color:var(--t-tx-ff1736,#ff1736)}
.thumb.has-img .fb{display:none}
.thumb.loading img{opacity:0}.thumb.loading{background:linear-gradient(100deg,var(--t-bg-12121c,#12121c) 30%,var(--t-bg-1d1d2c,#1d1d2c) 50%,var(--t-bg-12121c,#12121c) 70%) 0 0/200% 100%;animation:sh 1.2s linear infinite}
@keyframes sh{to{background-position:-200% 0}}
.info{padding:1rem}.info h2{margin:0;font-size:1.05rem;display:flex;justify-content:space-between;gap:.75rem;overflow-wrap:anywhere}
.info h2 a{color:inherit;text-decoration:none}.info h2 a::after{content:'';position:absolute;inset:0;z-index:1}
.info p{margin:.5rem 0 0;color:var(--t-tx-9ca3af,#9ca3af);font-size:.9rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.meta{display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-top:.75rem;font-size:.75rem;color:var(--t-tx-6b7280,#6b7280);min-height:2rem}
.meta button{position:relative;z-index:2;background:var(--t-bg-12121c,#12121c);color:var(--t-tx-f3f4f6,#f3f4f6);border:1px solid var(--t-bd-1b1b29,#1b1b29);border-radius:8px;padding:.45rem .8rem;cursor:pointer}
.meta button:hover{border-color:#ff1736}
dialog{background:var(--t-bg-030305,#030305);color:inherit;border:1px solid var(--t-bd-1b1b29,#1b1b29);border-radius:16px;width:98vw;max-width:98vw;height:96dvh;max-height:96dvh;padding:.5rem}
dialog[open]{display:flex;flex-direction:column;gap:.5rem}dialog::backdrop{background:#000c}
dialog iframe{flex:1;border:0;background:#fff;width:100%}.bar{display:flex;gap:.75rem;align-items:center;justify-content:flex-end;flex-wrap:wrap}
@media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}article:hover{transform:none}}
</style>
</head>
<body>
<nav aria-label="Language selector" style="position:fixed;top:12px;right:14px;z-index:9999;display:flex;gap:4px;padding:5px 7px;border:1px solid var(--t-bd-rgba-255-255-255-p18,rgba(255,255,255,.18));border-radius:10px;background:var(--t-bg-rgba-5-3-8-p88,rgba(5,3,8,.88));backdrop-filter:blur(12px);font:700 11px monospace;">
    <a href="{{ route('locale.switch', ['lang' => 'id']) }}" lang="id" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'id' ? '#fff' : 'var(--t-tx-9ca3af,#9ca3af)' }};background:{{ app()->getLocale() === 'id' ? '#ff1736' : 'transparent' }};">ID</a>
    <a href="{{ route('locale.switch', ['lang' => 'en']) }}" lang="en" style="padding:5px 8px;border-radius:6px;text-decoration:none;color:{{ app()->getLocale() === 'en' ? '#fff' : 'var(--t-tx-9ca3af,#9ca3af)' }};background:{{ app()->getLocale() === 'en' ? '#ff1736' : 'transparent' }};">EN</a>
</nav>

<main>
<a href="{{ route('portfolio.index') }}">{{ __('portfolio.page_047') }}</a>
<h1>{{ __('portfolio.page_046') }}</h1>
@php($categories = $sites->pluck('category')->filter()->unique()->sort())
@if ($categories->isNotEmpty())
<div class="chips">
    <button type="button" class="chip" data-cat="" aria-pressed="true">{{ __('portfolio.showcase_all') }}</button>
    @foreach ($categories as $category)
    <button type="button" class="chip" data-cat="{{ $category }}" aria-pressed="false">{{ $category }}</button>
    @endforeach
</div>
@endif
<div class="grid">
@php($views = \App\Support\Views::all())
@forelse ($sites as $site)
    <x-portfolio-card :href="route('showcase.show', $site)" :title="$site->title" category="Web Development" :image="$site->thumbnail ? ($site->thumbnail->path === null ? route('drive.file', $site->thumbnail) : $site->thumbnail->url) : null" :text="$site->description" :views="$views['views:website:'.$site->id] ?? 0" data-cat="{{ $site->category }}" />
@empty
    <p>{{ __('portfolio.page_049') }}</p>
@endforelse
</div>
</main>
<script>
document.querySelectorAll('.chip').forEach(chip => chip.onclick = () => {
    document.querySelectorAll('.chip').forEach(c => c.setAttribute('aria-pressed', c === chip));
    document.querySelectorAll('.pc').forEach(a => a.hidden = chip.dataset.cat !== '' && a.dataset.cat !== chip.dataset.cat);
});
</script>
@include('partials.theme-toggle', ['class' => 'theme-toggle-float'])
</body>
</html>
