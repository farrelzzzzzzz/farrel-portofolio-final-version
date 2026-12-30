<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Str;

/** Metadata website + gambar thumbnail: screenshot (bila dikonfigurasi) -> Open Graph -> favicon. */
class WebsitePreview
{
    private const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'image/vnd.microsoft.icon' => 'ico', 'image/x-icon' => 'ico',
    ];

    public function __construct(private SafeHttp $http) {}

    public function inspect(string $url): array
    {
        $info = ['status' => 0, 'error' => null, 'title' => null, 'description' => null,
            'og' => null, 'icons' => [], 'embeddable' => null, 'url' => $url];
        try {
            $r = $this->http->get($url, 1024 * 1024, 8);
        } catch (\RuntimeException $e) {
            logger()->warning('Preview: website gagal diperiksa', ['host' => parse_url($url, PHP_URL_HOST), 'error' => $e->getMessage()]);

            return ['error' => $e->getMessage()] + $info;
        }
        $info['status'] = $r['status'];
        $info['url'] = $r['url'];
        if ($r['status'] < 200 || $r['status'] >= 300) {
            return ['error' => "Website merespons HTTP {$r['status']}."] + $info;
        }
        $info['embeddable'] = FrameCheck::fromHeaders($r['headers']);

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $html = mb_scrub($r['body'], 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8">'.($html ?: ' '), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $x = new DOMXPath($dom);

        $meta = function (string ...$names) use ($x) {
            foreach ($names as $name) {
                foreach ($x->query("//meta[@property='$name' or @name='$name']/@content") as $node) {
                    if (($v = trim($node->nodeValue)) !== '') {
                        return $v;
                    }
                }
            }

            return null;
        };
        $absolute = function (?string $ref) use ($r) {
            if (! $ref) {
                return null;
            }
            try {
                return (string) UriResolver::resolve(Utils::uriFor($r['url']), Utils::uriFor($ref));
            } catch (\Throwable) {
                return null;
            }
        };

        $title = $meta('og:title') ?? trim($x->evaluate('string(//title)'));
        $description = $meta('og:description', 'description');
        $info['title'] = $title ? Str::limit(Str::squish($title), 250, '') : null;
        $info['description'] = $description ? Str::limit(Str::squish($description), 300) : null;
        $info['og'] = $absolute($meta('og:image', 'og:image:url', 'twitter:image'));

        foreach ($x->query("//link[contains(translate(@rel,'ICON','icon'),'icon')]") as $link) {
            $info['icons'][] = $absolute($link->getAttribute('href'));
        }
        $info['icons'] = array_slice(array_values(array_filter($info['icons'])), 0, 2);
        $info['icons'][] = $absolute('/favicon.ico');

        return $info;
    }

    /** @return array{bytes:string, mime:string, ext:string, source:string}|null */
    public function thumbnail(string $url, array $info): ?array
    {
        $template = (string) config('integrations.screenshot.url');
        // Halaman 404/5xx tidak difoto. 401/403/429 sering hanya memblokir bot, jadi tetap dicoba.
        if ($template !== '' && (($info['status'] >= 200 && $info['status'] < 300) || in_array($info['status'], [401, 403, 429], true))) {
            $key = config('integrations.screenshot.key');
            $headers = $key ? [config('integrations.screenshot.key_header') => $key] : [];
            $image = $this->image(str_replace('{url}', rawurlencode($url), $template),
                (int) config('integrations.screenshot.timeout'), $headers);
            if ($image) {
                return $image + ['source' => 'screenshot'];
            }
        }
        if ($info['og'] && ($image = $this->image($info['og'], 8))) {
            return $image + ['source' => 'og'];
        }
        foreach ($info['icons'] as $icon) {
            if ($image = $this->image($icon, 5)) {
                return $image + ['source' => 'favicon'];
            }
        }

        return null;
    }

    /** Tipe ditentukan dari isi file, bukan header. SVG/HTML ditolak. */
    private function image(string $url, int $seconds, array $headers = []): ?array
    {
        try {
            $r = $this->http->get($url, 5 * 1024 * 1024, $seconds, $headers);
        } catch (\RuntimeException $e) {
            logger()->info('Preview: gambar gagal diambil', ['host' => parse_url($url, PHP_URL_HOST), 'error' => $e->getMessage()]);

            return null;
        }
        $size = $r['status'] === 200 && ! $r['truncated'] && $r['body'] !== '' ? @getimagesizefromstring($r['body']) : false;
        $ext = $size ? (self::TYPES[$size['mime']] ?? null) : null;

        if (! $ext) {
            logger()->warning('Preview: respons bukan gambar yang valid', ['host' => parse_url($url, PHP_URL_HOST), 'status' => $r['status'], 'truncated' => $r['truncated']]);
        }

        return $ext ? ['bytes' => $r['body'], 'mime' => $size['mime'], 'ext' => $ext] : null;
    }
}
