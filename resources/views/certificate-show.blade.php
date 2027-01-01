<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">@include('partials.favicon')@include('partials.theme')<meta name="viewport" content="width=device-width,initial-scale=1">
@include('partials.seo', ['title' => $certificate->title.' — Farrel Balapradhana', 'description' => $certificate->issuer.' '.$certificate->date, 'path' => '/certificates/'.$certificate->id])
<style>*{box-sizing:border-box}body{margin:0;background:var(--t-bg-030305,#030305);color:var(--t-tx-f3f4f6,#f3f4f6);font-family:'Instrument Sans',system-ui,sans-serif}main{max-width:960px;margin:auto;padding:2rem 1rem 3rem}a{color:var(--t-tx-ff1736,#ff1736)}img,iframe{display:block;width:100%;border:1px solid var(--t-bd-23232c,#23232c);border-radius:16px}iframe{height:75vh;background:#fff}.act{display:flex;flex-wrap:wrap;gap:.75rem;margin:1.5rem 0}.act a,.act button{display:inline-flex;align-items:center;min-height:44px;padding:0 1.25rem;border:1px solid #ff1736;border-radius:10px;background:none;color:var(--t-tx-ff1736,#ff1736);font:700 .9rem inherit;text-decoration:none;cursor:pointer}</style>
</head>
<body>
@php($pdf = $certificate->pdf_file ? asset('storage/'.$certificate->pdf_file) : null)
<main>
    <a href="{{ route('certificates') }}">&larr; {{ __('portfolio.page_030') }}</a>
    <h1>{{ $certificate->title }}</h1>
    <p>{{ $certificate->issuer }} {{ $certificate->date ? '· '.$certificate->date : '' }}</p>
    @if ($certificate->image)<img src="{{ $certificate->image }}" alt="{{ $certificate->title }}">@endif
    <div class="act">
        @if ($pdf)
            <button type="button" id="pdf-btn" data-src="{{ $pdf }}">Preview PDF</button>
            <a href="{{ $pdf }}" target="_blank" rel="noopener">{{ __('portfolio.page_033') }}</a>
        @endif
        @if ($certificate->credential_url)<a href="{{ $certificate->credential_url }}" target="_blank" rel="noopener noreferrer">{{ __('portfolio.page_034') }}</a>@endif
    </div>
</main>
<script>
document.getElementById('pdf-btn')?.addEventListener('click', e => {
    const f = document.createElement('iframe'); f.src = e.target.dataset.src; f.title = 'PDF';
    document.querySelector('main').append(f); e.target.remove();
});
</script>
@include('partials.theme-toggle', ['class' => 'theme-toggle-float'])
</body>
</html>
