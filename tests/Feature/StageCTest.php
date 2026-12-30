<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Project;
use App\Services\MediaFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class StageCTest extends SecureTestCase
{
    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->publicDir = sys_get_temp_dir() . '/pub-' . uniqid();
        mkdir($this->publicDir);
        $this->app->usePublicPath($this->publicDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    // ---------- bantuan ----------

    private function form(string $status, array $files = [], string $title = 'Proyek'): array
    {
        return ['title' => $title, 'category' => '3D Design', 'status' => $status] + $files;
    }

    private function allFiles(): array
    {
        return ['thumbnail' => $this->png(), 'pdf_file' => $this->pdf(),
            'model_file' => $this->realFile('m.obj', 'v 0 0 0')];
    }

    private function createProject(string $status = 'Published', ?array $files = null): Project
    {
        $this->actingAs($this->admin)->post('/admin/projects', $this->form($status, $files ?? $this->allFiles()))
            ->assertSessionHasNoErrors();

        return Project::latest('id')->first();
    }

    private function keys(Project $project): array
    {
        return array_values(array_unique(array_map(MediaFiles::key(...), $project->mediaValues())));
    }

    private function files(string $disk): array
    {
        return array_values(array_filter(Storage::disk($disk)->allFiles(), fn ($f) => $f !== '.htaccess'));
    }

    private function cert(array $extra = []): array
    {
        return ['title' => 'S', 'issuer' => 'I'] + $extra;
    }

    // ---------- penghapusan ----------

    public function test_deleting_project_removes_its_files_even_when_stored_as_full_url(): void
    {
        $project = $this->createProject();
        $this->assertStringStartsWith('http', $project->getRawOriginal('thumbnail'));
        $this->assertCount(3, $this->files('public'));

        $this->delete("/admin/projects/{$project->id}");

        $this->assertDatabaseCount('projects', 0);
        $this->assertSame([], $this->files('public'));
        $this->assertSame([], $this->files('local'));
    }

    public function test_deleting_certificate_removes_image_and_pdf(): void
    {
        $this->actingAs($this->admin)->post('/admin/certificates',
            $this->cert(['image' => $this->png(), 'pdf_file' => $this->pdf()]))->assertSessionHasNoErrors();
        $this->assertCount(2, $this->files('public'));

        $this->delete('/admin/certificates/' . Certificate::first()->id);

        $this->assertSame([], $this->files('public'));
    }

    // ---------- replace ----------

    public function test_replacing_certificate_image_removes_old_image(): void
    {
        $this->actingAs($this->admin)->post('/admin/certificates', $this->cert(['image' => $this->png()]));
        $certificate = Certificate::first();
        $old = MediaFiles::key($certificate->image);

        $this->put("/admin/certificates/{$certificate->id}", $this->cert(['image' => $this->png()]))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists(MediaFiles::key($certificate->fresh()->image));
    }

    public function test_replacing_project_thumbnail_updates_gallery_and_removes_old(): void
    {
        $project = $this->createProject();
        $old = MediaFiles::key($project->getRawOriginal('thumbnail'));

        $this->put("/admin/projects/{$project->id}", $this->form('Published', ['thumbnail' => $this->png()]))
            ->assertSessionHasNoErrors();

        $project->refresh();
        Storage::disk('public')->assertMissing($old);
        $this->assertSame([$project->thumbnail], $project->gallery);
        $this->assertCount(3, $this->files('public'));
    }

    public function test_project_replace_database_failure_keeps_old_and_drops_new(): void
    {
        $project = $this->createProject();
        $before = $this->files('public');
        Project::updating(fn () => throw new \RuntimeException('db gagal'));

        $this->put("/admin/projects/{$project->id}", $this->form('Published', $this->allFiles()))->assertStatus(500);

        $this->assertSame($before, $this->files('public'));
    }

    // ---------- file bersama & URL asing ----------

    public function test_external_urls_never_delete_local_files(): void
    {
        Storage::disk('public')->put('certificates/a.png', 'x');
        $certificate = Certificate::create(['title' => 'S', 'issuer' => 'I',
            'image' => 'https://situs-lain.test/storage/certificates/a.png']);

        $this->actingAs($this->admin)->delete("/admin/certificates/{$certificate->id}");

        Storage::disk('public')->assertExists('certificates/a.png');
        foreach (['../.env', 'storage/../.env', '/videos/bawaan.mp4', 'https://images.unsplash.com/x'] as $value) {
            $this->assertNull(MediaFiles::key($value), $value);
        }
    }

    // ---------- akses Draft / Published ----------

    public function test_draft_files_are_private_and_require_login(): void
    {
        $project = $this->createProject('Draft');
        $this->assertSame([], $this->files('public'));
        $this->assertCount(3, $this->files('local'));
        Storage::disk('local')->assertExists('.htaccess');
        $urls = [$project->thumbnail, $project->model_file, $project->pdf_file];

        $this->post('/admin/logout');
        foreach ($urls as $url) {
            $this->assertStringContainsString("/media/projects/{$project->id}/", $url);
            $this->get($url)->assertNotFound();
        }

        $this->actingAs($this->admin);
        foreach ($urls as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        // Nama file yang tidak cocok ditolak
        $this->get("/media/projects/{$project->id}/thumbnail/lain.png")->assertNotFound();
        $this->get("/project/{$project->slug}")->assertOk()->assertSee($project->thumbnail);
    }

    public function test_published_media_uses_public_url_on_portfolio(): void
    {
        $project = $this->createProject();
        $this->post('/admin/logout');

        $this->assertStringContainsString('/storage/thumbnails/', $project->thumbnail);
        Storage::disk('public')->assertExists(MediaFiles::key($project->thumbnail));
        $this->get('/')->assertOk()->assertSee($project->thumbnail);
        $this->get("/project/{$project->slug}")->assertOk()->assertSee($project->thumbnail);
    }

    public function test_status_change_moves_files_without_changing_database_values(): void
    {
        $project = $this->createProject();
        $raw = $project->mediaValues();

        $this->put("/admin/projects/{$project->id}", $this->form('Draft'))->assertSessionHasNoErrors();
        $this->assertSame([], $this->files('public'));
        $this->assertEqualsCanonicalizing($this->keys($project), $this->files('local'));
        $this->assertSame($raw, $project->fresh()->mediaValues());

        $this->put("/admin/projects/{$project->id}", $this->form('Published'))->assertSessionHasNoErrors();
        $this->assertSame([], $this->files('local'));
        $this->assertEqualsCanonicalizing($this->keys($project), $this->files('public'));
    }

    public function test_failed_publish_keeps_draft_files_private(): void
    {
        $project = $this->createProject('Draft');
        Project::updating(fn () => throw new \RuntimeException('db gagal'));

        $this->put("/admin/projects/{$project->id}", $this->form('Published'))->assertStatus(500);

        $this->assertSame([], $this->files('public'));
        $this->assertCount(3, $this->files('local'));
    }

    public function test_file_used_by_public_data_stays_public_when_project_is_draft(): void
    {
        $project = $this->createProject();
        $thumbnail = $project->getRawOriginal('thumbnail');
        $certificate = Certificate::create(['title' => 'S', 'issuer' => 'I', 'image' => $thumbnail]);

        $this->put("/admin/projects/{$project->id}", $this->form('Draft'));
        $this->assertSame([MediaFiles::key($thumbnail)], $this->files('public'));

        $this->delete("/admin/certificates/{$certificate->id}");
        $this->assertSame([], $this->files('public'));
        $this->assertCount(3, $this->files('local'));
    }

    public function test_command_secures_old_draft_files(): void
    {
        Storage::disk('public')->put('videos/lama.mp4', 'isi');
        Project::create(['title' => 'D', 'slug' => 'd', 'category' => 'Animation', 'status' => 'Draft',
            'video_file' => 'http://127.0.0.1:8000/storage/videos/lama.mp4']);

        $this->artisan('media:secure-drafts')->assertSuccessful();
        Storage::disk('public')->assertExists('videos/lama.mp4');

        $this->artisan('media:secure-drafts --apply')->assertSuccessful();
        Storage::disk('public')->assertMissing('videos/lama.mp4');
        $this->assertSame('isi', Storage::disk('local')->get('videos/lama.mp4'));
    }

    // ---------- stok ----------

}
