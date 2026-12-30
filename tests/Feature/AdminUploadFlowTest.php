<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Magazine;
use App\Models\Project;
use App\Models\WebShowcase;
use App\Services\SafeHttp;
use App\Services\WebsitePreview;
use App\Support\Uploads;
use Illuminate\Support\Facades\Storage;

/** Alur form admin lewat XHR, navigasi setelah simpan, dan statistik dashboard. */
class AdminUploadFlowTest extends SecureTestCase
{
    private function ajax(string $token = 'token-uji-0001'): static
    {
        return $this->actingAs($this->admin)->withHeaders(['Accept' => 'application/json', 'X-Upload-Token' => $token]);
    }

    private function image(array $extra = []): array
    {
        return $extra + ['title' => 'Gambar', 'category' => 'Graphic Design', 'status' => 'Published', 'thumbnail' => $this->png()];
    }

    public function test_success_is_json_and_same_token_never_saves_twice(): void
    {
        $first = $this->ajax()->post('/admin/projects', $this->image())->assertOk()
            ->assertJson(['ok' => true, 'redirect' => route('admin.assets', 'image')]);
        $second = $this->ajax()->post('/admin/projects', $this->image())->assertOk();

        $this->assertSame($first->json(), $second->json());
        $this->assertDatabaseCount('projects', 1);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_every_category_redirects_to_its_filter(): void
    {
        $this->withoutExceptionHandling();
        $cases = [
            '3d' => ['/admin/projects', $this->image(['category' => '3D Design', 'model_file' => $this->realFile('m.glb', 'glTF')])],
            'video' => ['/admin/projects', $this->image(['category' => 'Animation', 'video_file' => $this->realFile('v.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom")])],
            'figma' => ['/admin/projects', $this->image(['category' => 'UI/UX Design', 'figma_url' => 'https://www.figma.com/embed?x=1'])],
            'canva' => ['/admin/projects', $this->image(['category' => 'Canva', 'canva_url' => 'https://www.canva.com/design/x'])],
            'certificate' => ['/admin/certificates', ['title' => 'S', 'issuer' => 'I', 'pdf_file' => $this->pdf()]],
            'magazine' => ['/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()]],
        ];
        $i = 0;
        foreach ($cases as $filter => [$url, $data]) {
            $this->ajax('token-kategori-'.$i++)->post($url, $data)->assertOk()
                ->assertJson(['ok' => true, 'redirect' => route('admin.assets', $filter)]);
        }
        $this->assertDatabaseCount('projects', 4);
        $this->assertSame(1, Certificate::count());
        $this->assertSame(1, Magazine::count());
    }

    public function test_validation_failure_releases_token_so_retry_works(): void
    {
        $this->ajax()->post('/admin/projects', $this->image(['thumbnail' => $this->realFile('a.exe', 'MZ')]))
            ->assertStatus(422)->assertJsonValidationErrors('thumbnail');
        $this->assertDatabaseCount('projects', 0);

        $this->ajax()->post('/admin/projects', $this->image())->assertOk();
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_oversized_file_is_rejected(): void
    {
        $big = $this->realFile('big.png', base64_decode('iVBORw0KGgo=').str_repeat('0', Uploads::SPECS['thumbnail']['kb'] * 1024 + 1024));
        $this->ajax()->post('/admin/projects', $this->image(['thumbnail' => $big]))->assertJsonValidationErrors('thumbnail');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_storage_failure_never_reports_success(): void
    {
        Storage::disk('public')->put('thumbnails', 'berkas penghalang folder');
        $response = $this->ajax()->post('/admin/projects', $this->image());

        $this->assertNotSame(200, $response->status());
        $this->assertNull($response->json('ok'));
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_guest_gets_401_and_plain_form_still_redirects(): void
    {
        $this->withHeaders(['Accept' => 'application/json', 'X-Upload-Token' => 'token-tamu-0001'])
            ->post('/admin/projects', [])->assertStatus(401);
        $this->flushHeaders();
        $this->actingAs($this->admin)->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()])
            ->assertRedirect(route('admin.assets', 'magazine'));
    }

    public function test_website_save_edit_toggle_delete(): void
    {
        // DNS dan pengambilan halaman ditiru
        $this->app->instance(SafeHttp::class, new class extends SafeHttp {
            protected function resolve(string $host): array { return ['93.184.216.34']; }
        });
        $this->mock(WebsitePreview::class, fn ($m) => $m->shouldReceive('inspect')->andReturnUsing(
            fn ($url) => ['url' => $url, 'title' => null, 'description' => null, 'embeddable' => null, 'error' => '']));
        $data = ['title' => 'W', 'url' => 'https://example.com', 'is_published' => '0'];
        $this->ajax()->post('/admin/web-showcase', $data)->assertOk()
            ->assertJson(['redirect' => route('admin.assets', 'website')]);
        $site = WebShowcase::sole();
        $this->assertFalse($site->is_published);
        $this->flushHeaders();
        $this->patch("/admin/web-showcase/{$site->id}/toggle");
        $this->assertTrue($site->fresh()->is_published);
        $this->delete("/admin/web-showcase/{$site->id}");
        $this->assertDatabaseCount('web_showcases', 0);
    }

    public function test_dashboard_stats_match_database_and_forms_render(): void
    {
        foreach (['Graphic Design', 'Canva', 'Canva', 'Web Development'] as $i => $category) {
            Project::create(['title' => "P$i", 'slug' => "p$i", 'category' => $category, 'status' => 'Published']);
        }
        WebShowcase::create(['title' => 'W', 'url' => 'https://example.com', 'description' => '']);

        $response = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $stats = $response->viewData('stats');
        $this->assertSame([5, 1, 2, 2], [$stats['total'], $stats['image'], $stats['canva'], $stats['website']]);
        $this->assertSame(8, substr_count($response->getContent(), 'data-asset-form method="POST"'));
        $this->assertStringNotContainsStringIgnoringCase('umkm', $response->getContent());

        $this->get('/admin/magazines/create')->assertRedirect(route('admin.dashboard', ['add' => 'magazine']));
        foreach (['/admin/assets/magazine', '/admin/web-showcase', '/admin/web-showcase?edit='.WebShowcase::sole()->id,
            '/admin/projects/'.Project::first()->id.'/edit'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
