<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\DriveFile;
use App\Models\Magazine;
use App\Models\Project;
use App\Models\WebShowcase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

/** Alur CRUD dengan Google Drive TIRUAN (Http::fake). Tidak menyentuh akun Drive asli. */
class DriveIntegrationTest extends SecureTestCase
{
    /** @var array<string,string> drive_id => isi */
    private array $remote = [];

    /** @var array<string,list<int>> method => status gagal berikutnya (0 = lolos) */
    private array $fail = [];

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        $this->app->instance(\App\Services\SafeHttp::class, new class extends \App\Services\SafeHttp
        {
            protected function resolve(string $host): array
            {
                return ['93.184.216.34'];
            }
        });
        $root = sys_get_temp_dir().'/drive-test-'.uniqid();
        foreach (['public', 'local'] as $disk) {
            config(["filesystems.disks.$disk" => [
                'driver' => 'gdrive', 'bucket' => $disk, 'legacy_root' => "$root/$disk",
                'url' => 'http://localhost/storage', 'throw' => false,
            ]]);
        }
        Storage::forgetDisk(['public', 'local']);
        config(['integrations.drive' => ['client_id' => 'x', 'client_secret' => 'x', 'refresh_token' => 'x', 'folder_id' => 'folder']]);
        Http::fake(fn (Request $request) => $this->drive($request));
    }

    private function drive(Request $request)
    {
        $url = $request->url();
        $method = $request->method();
        if (str_contains($url, 'oauth2')) {
            return Http::response(['access_token' => 't']);
        }
        if (! str_contains($url, 'googleapis')) {
            return Http::response('ok');
        }
        if (! empty($this->fail[$method]) && ($status = array_shift($this->fail[$method]))) {
            return Http::response([], $status);
        }
        if (str_contains($url, 'uploadType=resumable')) {
            return Http::response([], 200, ['Location' => 'https://www.googleapis.com/session/'.++$this->seq]);
        }
        preg_match('#files/([^/?]+)#', $url, $m);
        $id = $m[1] ?? 'id'.basename($url);
        if ($method === 'PUT' || $method === 'PATCH') {
            $this->remote[$id] = $request->body();

            return Http::response(['id' => $id, 'size' => strlen($request->body()), 'md5Checksum' => md5($request->body())]);
        }
        if ($method === 'POST') {
            $copy = 'copy'.++$this->seq;
            $this->remote[$copy] = $this->remote[$id];

            return Http::response(['id' => $copy]);
        }
        if (! isset($this->remote[$id])) {
            return Http::response([], 404);
        }
        if ($method === 'DELETE') {
            unset($this->remote[$id]);

            return Http::response('', 204);
        }

        return Http::response($this->remote[$id]);
    }

    private function assertConsistent(int $count): void
    {
        $this->assertEqualsCanonicalizing(array_keys($this->remote), DriveFile::pluck('drive_id')->all());
        $this->assertCount($count, $this->remote);
    }

    private function video()
    {
        return $this->realFile('v.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));
    }

    private function project(array $extra = []): array
    {
        return $extra + ['title' => 'P', 'category' => '3D Design', 'status' => 'Published'];
    }

    public function test_project_crud_for_image_model_video_pdf(): void
    {
        $this->actingAs($this->admin)->post('/admin/projects', $this->project([
            'thumbnail' => $this->png(), 'model_file' => $this->realFile('m.obj', "v 0 0 0\n"),
            'video_file' => $this->video(), 'pdf_file' => $this->pdf(),
        ]))->assertSessionHasNoErrors();
        $this->assertConsistent(4);

        $thumb = DriveFile::where('path', 'like', 'thumbnails/%')->sole();
        $this->assertSame('image/png', $thumb->mime_type);
        $this->assertSame($this->remote[$thumb->drive_id], $this->get('/storage/'.$thumb->path)->assertOk()->streamedContent());

        $project = Project::sole();
        $this->put("/admin/projects/{$project->id}", $this->project(['thumbnail' => $this->png('b.png')]))->assertSessionHasNoErrors();
        $this->assertConsistent(4);
        $this->assertNull(DriveFile::find($thumb->id));

        $this->delete("/admin/projects/{$project->id}");
        $this->assertConsistent(0);
    }

    public function test_draft_is_private_until_published(): void
    {
        $this->actingAs($this->admin)->post('/admin/projects', $this->project(['status' => 'Draft', 'thumbnail' => $this->png()]));
        $path = DriveFile::where('disk', 'local')->sole()->path;
        $project = Project::sole();
        $url = $project->thumbnail;
        $this->get($url)->assertOk();
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->get('/storage/'.$path)->assertNotFound();

        $this->actingAs($this->admin)->put("/admin/projects/{$project->id}", $this->project())->assertSessionHasNoErrors();
        $this->assertSame('public', DriveFile::sole()->disk);
        $this->assertConsistent(1);
    }

    public function test_certificate_crud(): void
    {
        $data = ['title' => 'C', 'issuer' => 'I'];
        $this->actingAs($this->admin)->post('/admin/certificates', $data + ['image' => $this->png(), 'pdf_file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->assertConsistent(2);
        $certificate = Certificate::sole();
        $old = $certificate->pdf_file;
        $this->get('/storage/'.$old)->assertOk();
        $this->put("/admin/certificates/{$certificate->id}", $data + ['pdf_file' => $this->pdf('b.pdf'), 'image' => $certificate->getRawOriginal('image')]);
        $this->assertNotSame($old, $certificate->fresh()->pdf_file);
        $this->assertConsistent(2);
        $this->delete("/admin/certificates/{$certificate->id}");
        $this->assertConsistent(0);
    }

    public function test_magazine_crud(): void
    {
        $this->actingAs($this->admin)->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf(), 'cover_image' => $this->png()])->assertSessionHasNoErrors();
        $this->assertConsistent(2);
        $magazine = Magazine::sole();
        $this->get("/magazine/{$magazine->id}/pdf")->assertOk();
        $this->put("/admin/magazines/{$magazine->id}", ['title' => 'M', 'pdf' => $this->pdf('b.pdf')])->assertSessionHasNoErrors();
        $this->assertConsistent(2);
        $this->delete("/admin/magazines/{$magazine->id}");
        $this->assertConsistent(0);
    }

    public function test_web_showcase_crud_and_visibility(): void
    {
        $data = ['title' => 'W', 'description' => 'D', 'url' => 'https://example.com'];
        $this->actingAs($this->admin)->post('/admin/web-showcase', $data)->assertSessionHasNoErrors();
        $site = WebShowcase::sole();
        $this->put("/admin/web-showcase/{$site->id}", ['title' => 'W2'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('W2', $site->fresh()->title);
        $this->delete("/admin/web-showcase/{$site->id}");
        $this->assertSame(0, WebShowcase::count());
        $this->assertConsistent(0);
    }

    public function test_guest_cannot_upload(): void
    {
        $this->post('/admin/projects', $this->project(['thumbnail' => $this->png()]))->assertRedirect();
        $this->assertConsistent(0);
    }

    public function test_failed_upload_saves_nothing_and_keeps_old_file(): void
    {
        // file pertama berhasil, file kedua gagal
        $this->fail['PUT'] = [0, 500];
        $this->actingAs($this->admin)->post('/admin/projects', $this->project(['thumbnail' => $this->png(), 'pdf_file' => $this->pdf()]))->assertSessionHasErrors();
        $this->assertSame(0, Project::count());
        $this->assertConsistent(0);

        $this->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()]);
        $magazine = Magazine::sole();
        $this->fail['PUT'] = [500];
        $this->put("/admin/magazines/{$magazine->id}", ['title' => 'M', 'pdf' => $this->pdf('b.pdf')])->assertSessionHasErrors();
        $this->assertSame($magazine->pdf_path, $magazine->fresh()->pdf_path);
        $this->assertConsistent(1);
    }

    public function test_metadata_failure_removes_uploaded_file(): void
    {
        DriveFile::creating(fn () => throw new \RuntimeException('database down'));
        $this->actingAs($this->admin)->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()]);
        $this->assertSame(1, $this->seq); // file sempat terunggah
        $this->assertSame([], $this->remote);
        $this->assertSame(0, Magazine::count());
    }

    public function test_transient_errors_are_retried(): void
    {
        $this->actingAs($this->admin)->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()]);
        $this->fail['DELETE'] = [401, 503];
        $this->delete('/admin/magazines/'.Magazine::sole()->id);
        $this->assertConsistent(0);
    }

    public function test_failed_delete_is_retried_by_cleanup_command(): void
    {
        $this->actingAs($this->admin)->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()]);
        $this->post('/admin/magazines', ['title' => 'Masih dipakai', 'pdf' => $this->pdf()]);
        $this->fail['DELETE'] = [500, 500, 500];
        $this->delete('/admin/magazines/'.Magazine::where('title', 'M')->sole()->id);
        $this->assertConsistent(2); // metadata dipertahankan untuk dicoba lagi

        $this->artisan('drive:cleanup', ['--hours' => 0])->assertSuccessful();
        $this->assertConsistent(2);
        $this->artisan('drive:cleanup', ['--hours' => 0, '--apply' => true])->assertSuccessful();
        $this->assertConsistent(1);
    }
}
