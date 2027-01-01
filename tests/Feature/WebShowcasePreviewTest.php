<?php

namespace Tests\Feature;

use App\Models\DriveFile;
use App\Models\WebShowcase;
use App\Services\SafeHttp;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/** Preview otomatis dengan website, layanan screenshot, DNS, dan Google Drive TIRUAN. */
class WebShowcasePreviewTest extends SecureTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private array $remote = [];

    private int $seq = 0;

    private bool $driveDown = false;

    private bool $shotOk = true;

    private bool $siteDown = false;

    private bool $ogOk = true;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        config([
            'integrations.drive' => ['client_id' => 'x', 'client_secret' => 'x', 'refresh_token' => 'x', 'folder_id' => 'f'],
            'integrations.screenshot' => ['url' => 'https://shot.test/?u={url}', 'key' => 'secret', 'key_header' => 'x-api-key', 'timeout' => 30],
        ]);
        $this->app->instance(SafeHttp::class, new class extends SafeHttp
        {
            protected function resolve(string $host): array
            {
                return match ($host) {
                    'rebind.test' => ['93.184.216.34', '127.0.0.1'],
                    'intranet.test' => ['10.0.0.5'],
                    'nodns.test' => [],
                    default => ['93.184.216.34'],
                };
            }
        });
        Http::fake(fn (Request $r) => $this->fake($r));
    }

    private function fake(Request $r)
    {
        $url = $r->url();
        $png = base64_decode(self::PNG);
        if (str_contains($url, 'oauth2')) {
            return Http::response(['access_token' => 't']);
        }
        if (str_contains($url, 'googleapis')) {
            if ($this->driveDown) {
                return Http::response([], 500);
            }
            if (str_contains($url, 'uploadType=resumable')) {
                return Http::response([], 200, ['Location' => 'https://www.googleapis.com/session/'.++$this->seq]);
            }
            $id = basename(parse_url($url, PHP_URL_PATH));
            if ($r->method() === 'PUT') {
                $this->remote["id$id"] = $r->body();

                return Http::response(['id' => "id$id", 'size' => strlen($r->body())]);
            }
            if ($r->method() === 'DELETE') {
                unset($this->remote[$id]);

                return Http::response('', 204);
            }

            return Http::response($this->remote[$id] ?? '', isset($this->remote[$id]) ? 200 : 404);
        }
        if (str_starts_with($url, 'https://shot.test')) {
            return $this->shotOk ? Http::response($png) : Http::response('<html>blocked</html>', 200);
        }
        if (str_contains($url, 'redirect.test')) {
            return Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data']);
        }
        if ($this->siteDown) {
            throw new ConnectionException('timeout');
        }
        if (str_ends_with($url, '/og.png')) {
            return $this->ogOk ? Http::response($png) : Http::response('', 404);
        }
        if (str_ends_with($url, '.ico')) {
            return Http::response('', 404);
        }

        return Http::response('<html><head><title>Judul Situs</title><meta name="description" content="Ringkasan">'
            .'<meta property="og:image" content="/og.png"></head></html>', 200, ['X-Frame-Options' => 'DENY']);
    }

    private function add(array $data = [])
    {
        return $this->actingAs($this->admin)->post('/admin/web-showcase', $data + ['title' => 'Situs Uji', 'url' => 'https://example.com', 'is_published' => 1]);
    }

    public function test_live_preview_loads_only_on_detail_page(): void
    {
        $this->add()->assertSessionHasNoErrors();
        $this->assertNull(WebShowcase::sole()->thumbnail_id);
        $this->assertSame(0, DriveFile::count());
        WebShowcase::sole()->update(['embeddable' => true]);
        $url = route('showcase.show', WebShowcase::sole());
        $this->get('/web-showcase')->assertOk()->assertSee($url, false)->assertDontSee('<iframe', false);
        $this->get($url)->assertOk()->assertSee('data-src="https://example.com"', false)->assertSee('Visit Website')->assertDontSee('<iframe', false);
    }

    public function test_blocked_site_shows_fallback_without_iframe(): void
    {
        $this->add();
        WebShowcase::sole()->update(['embeddable' => false]);
        $this->get(route('showcase.show', WebShowcase::sole()))->assertOk()->assertSee('tidak mendukung live preview')->assertDontSee('data-src=', false);
    }

    public function test_invalid_and_internal_urls_are_rejected(): void
    {
        foreach ([
            'bukan url', 'ftp://example.com', 'file:///etc/passwd', 'http://localhost', 'http://127.0.0.1', 'http://10.1.2.3',
            'http://192.168.0.1', 'http://169.254.169.254/latest', 'http://100.100.100.200', 'http://[::1]', 'http://[::ffff:127.0.0.1]',
            'http://[fd00::1]', 'http://2130706433', 'http://0x7f.0.0.1', 'https://user:pw@example.com', 'https://example.com:22',
            'https://rebind.test', 'https://intranet.test', 'https://nodns.test', 'http://metadata.google.internal',
        ] as $url) {
            $this->add(['url' => $url])->assertSessionHasErrors('url');
        }
        $this->assertSame(0, WebShowcase::count());
    }

    public function test_redirect_to_cloud_metadata_is_not_followed(): void
    {
        $this->add(['url' => 'https://redirect.test'])->assertSessionHasNoErrors()->assertSessionHas('warning');
        $this->assertNull(WebShowcase::sole()->embeddable);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '169.254'));
    }

    public function test_guest_cannot_refresh(): void
    {
        $this->add();
        auth()->logout();
        $this->post('/admin/web-showcase/'.WebShowcase::sole()->id.'/refresh')->assertRedirect();
    }
}
