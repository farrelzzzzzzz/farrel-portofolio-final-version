@php
    $base = rtrim(config('app.url'), '/');
    $url = $base.($path ?? '/');
    $desc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description ?? ''))) ?: __('portfolio.seo_home_desc'), 160);
    $img = url(($image ?? null) ?: asset('images/og-cover.jpg'));
    $person = ['@type' => 'Person', '@id' => $base.'/#person', 'name' => 'Farrel Balapradhana', 'url' => $base.'/', 'image' => asset('images/og-cover.jpg'), 'sameAs' => ['https://github.com/farrelzzzzzzz']];
    $graph = [$person, ['@type' => 'WebSite', '@id' => $base.'/#website', 'name' => 'Farrel Balapradhana', 'url' => $base.'/', 'publisher' => ['@id' => $base.'/#person']]];
    if (! empty($work)) {
        $graph[] = ['@type' => 'CreativeWork', 'name' => $work, 'url' => $url, 'description' => $desc, 'image' => $img, 'creator' => ['@id' => $base.'/#person']];
    }
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $desc }}">
<meta name="robots" content="{{ ($noindex ?? false) ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
<link rel="canonical" href="{{ $url }}">
<meta property="og:type" content="{{ empty($work) ? 'website' : 'article' }}">
<meta property="og:site_name" content="Farrel Balapradhana">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:image" content="{{ $img }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $desc }}">
<meta name="twitter:image" content="{{ $img }}">
<script type="application/ld+json">{!! $jsonLd !!}</script>
