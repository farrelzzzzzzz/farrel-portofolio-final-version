<?php

use App\Models\Magazine;
use App\Models\Project;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
])->group(function () {
    Route::get('/robots.txt', function () {
        $base = rtrim(config('app.url'), '/');

        return response("User-agent: *\nDisallow: /locale/\n\nSitemap: {$base}/sitemap.xml\n", 200, ['Content-Type' => 'text/plain']);
    });

    Route::get('/sitemap.xml', function () {
        $base = rtrim(config('app.url'), '/');
        $urls = [['/', null], ['/certificates', null], ['/web-showcase', null]];

        foreach (Project::where('status', 'Published')->get(['id', 'slug', 'updated_at']) as $p) {
            $urls[] = ['/project/'.rawurlencode($p->slug), $p->updated_at];
        }
        foreach (Magazine::get(['id', 'updated_at']) as $m) {
            $urls[] = ['/magazine/'.$m->id, $m->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$path, $date]) {
            $xml .= '<url><loc>'.e($base.$path).'</loc>'.($date ? '<lastmod>'.$date->toAtomString().'</lastmod>' : '').'</url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    });
});
