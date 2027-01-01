<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\DriveFile;
use App\Models\Magazine;
use App\Models\Project;
use App\Models\WebShowcase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Direct upload dengan Drive tiruan: ukuran dilaporkan metadata, isi hanya bagian awal. */
class DirectUploadTest extends SecureTestCase
{
    private const MAX = 125829120;

    private array $remote = [];

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['public', 'local'] as $disk) {
            config(["filesystems.disks.$disk" => [
                'driver' => 'gdrive', 'bucket' => $disk, 'legacy_root' => sys_get_temp_dir()."/du-$disk",
                'url' => 'http://localhost/storage', 'throw' => false,
            ]]);
        }
        Storage::forgetDisk(['public', 'local']);
        config(['integrations.drive' => ['client_id' => 'x', 'client_secret' => 'x', 'refresh_token' => 'x', 'folder_id' => 'f']]);
        $this->app->instance(\App\Services\SafeHttp::class, new class extends \App\Services\SafeHttp
        {
            protected function resolve(string $host): array
            {
                return ['93.184.216.34'];
            }
        });
        Http::fake(function (Request $r) {
            $url = $r->url();
            if (str_contains($url, 'oauth2')) {
                return Http::response(['access_token' => 't']);
            }
            if (str_contains($url, 'generateIds')) {
                return Http::response(['ids' => ['id'.++$this->seq]]);
            }
            if (str_contains($url, 'uploadType=resumable')) {
                return Http::response('', 200, ['Location' => 'https://upload.test/s']);
            }
            if (preg_match('#files/(\w+)#', $url, $m)) {
                if ($r->method() === 'DELETE') {
                    return Http::response('', 204);
                }

                if (str_ends_with($url, '/copy')) {
                    return Http::response(['id' => $m[1].'copy']);
                }

                return str_contains($url, 'alt=media')
                    ? Http::response($this->remote[$m[1]][0])
                    : Http::response(['id' => $m[1], 'size' => (string) $this->remote[$m[1]][1]]);
            }

            return Http::response('ok');
        });
    }

    /** Minta sesi, "unggah" ke Drive tiruan, kembalikan token. */
    private function upload_(string $field, string $name, string $head, int $size = self::MAX, string $context = '/admin/projects'): string
    {
        $token = $this->actingAs($this->admin)->postJson('/admin/uploads/session', compact('field', 'name', 'size', 'context'))
            ->assertOk()->json('token');
        $this->remote['id'.$this->seq] = [$head, $size];

        return $token;
    }

    private function bytes(string $type): string
    {
        return match ($type) {
            'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='),
            'pdf' => "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF",
            'mp4' => "\0\0\0\x18ftypmp42\0\0\0\0mp42isom".str_repeat("\0", 64),
            'glb' => "glTF\x02\0\0\0".str_repeat("\0", 64),
            default => '<?php echo 1;',
        };
    }

    private function project(string $category, array $direct, string $status = 'Published')
    {
        return $this->post('/admin/projects', ['title' => $category, 'category' => $category, 'status' => $status, 'direct' => $direct]);
    }

    public function test_every_category_accepts_exactly_120mb(): void
    {
        $this->project('3D Design', ['model_file' => $this->upload_('model_file', 'a.glb', $this->bytes('glb'))])->assertSessionHasNoErrors();
        $this->project('Graphic Design', ['thumbnail' => $this->upload_('thumbnail', 'a.png', $this->bytes('png'))])->assertSessionHasNoErrors();
        $this->project('Animation', ['video_file' => $this->upload_('video_file', 'a.mp4', $this->bytes('mp4'))])->assertSessionHasNoErrors();
        foreach (['UI/UX Design', 'Canva'] as $category) {
            $this->project($category, ['pdf_file' => $this->upload_('pdf_file', 'a.pdf', $this->bytes('pdf'))])->assertSessionHasNoErrors();
        }
        $this->post('/admin/magazines', ['title' => 'M', 'direct' => [
            'pdf' => $this->upload_('pdf', 'm.pdf', $this->bytes('pdf')),
            'cover_image' => $this->upload_('cover_image', 'c.png', $this->bytes('png')),
        ]])->assertSessionHasNoErrors();
        $this->post('/admin/certificates', ['title' => 'C', 'issuer' => 'I', 'direct' => [
            'image' => $this->upload_('image', 'c.png', $this->bytes('png')),
            'pdf_file' => $this->upload_('pdf_file', 'c.pdf', $this->bytes('pdf'), context: '/admin/certificates'),
        ]])->assertSessionHasNoErrors();
        $store = collect(app('router')->getRoutes())->first(fn ($r) => in_array('POST', $r->methods()) && str_contains($r->getActionName(), 'WebShowcaseController@save'));
        $this->post('/'.$store->uri(), ['title' => 'W', 'url' => 'https://example.com', 'direct' => [
            'thumbnail' => $this->upload_('thumbnail', 'w.png', $this->bytes('png'), context: '/admin/showcase'),
        ]])->assertSessionHasNoErrors();

        $this->assertSame(5, Project::count());
        $this->assertSame(1, Magazine::count());
        $this->assertSame(1, Certificate::count());
        $this->assertNotNull(WebShowcase::first()->thumbnail_id);
        $this->assertSame(10, DriveFile::where('size', self::MAX)->count());
        $this->assertStringContainsString('/storage/videos/', Project::firstWhere('category', 'Animation')->video_file);
    }

    public function test_draft_publish_edit_delete_and_stream_redirect(): void
    {
        $this->project('Animation', ['video_file' => $this->upload_('video_file', 'a.mp4', $this->bytes('mp4'))], 'Draft');
        $project = Project::first();
        $this->assertSame(1, DriveFile::where('disk', 'local')->count());

        config(['integrations.stream_redirect' => true]);
        $this->save_($project, 'Published', []);
        $url = $project->refresh()->video_file;
        $this->assertSame(1, DriveFile::where('disk', 'public')->count());
        $this->assertSame($url, $project->refresh()->video_file);
        $this->get(parse_url($url, PHP_URL_PATH))->assertRedirectContains('/api/stream?id=id1copy');

        $this->save_($project, 'Published', ['video_file' => $this->upload_('video_file', 'b.mp4', $this->bytes('mp4'))]);
        $this->assertNotSame($url, $project->refresh()->video_file);
        $this->assertSame(['id2'], DriveFile::pluck('drive_id')->all());

        $this->delete("/admin/projects/$project->id")->assertSessionHas('success');
        $this->assertSame(0, DriveFile::count());
    }

    private function save_(Project $project, string $status, array $direct): void
    {
        $this->actingAs($this->admin)->put("/admin/projects/$project->id", [
            'title' => 'Animation', 'category' => 'Animation', 'status' => $status, 'direct' => $direct,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    public function test_size_boundaries_per_field(): void
    {
        $fields = ['model_file' => 'a.glb', 'thumbnail' => 'a.png', 'video_file' => 'a.mp4', 'pdf_file' => 'a.pdf',
            'image' => 'a.png', 'pdf' => 'a.pdf', 'cover_image' => 'a.png'];
        $this->actingAs($this->admin);
        foreach ($fields as $field => $name) {
            foreach ([self::MAX - 1 => 200, self::MAX => 200, self::MAX + 1 => 422] as $size => $status) {
                $this->postJson('/admin/uploads/session', compact('field', 'name', 'size'))->assertStatus($status);
            }
        }
    }

    public function test_below_limit_is_saved_and_viewable(): void
    {
        $this->project('Animation', ['video_file' => $this->upload_('video_file', 'a.mp4', $this->bytes('mp4'), 1024)])->assertSessionHasNoErrors();
        $this->get(parse_url(Project::first()->video_file, PHP_URL_PATH))->assertOk();
    }

    public function test_token_cannot_be_tampered_moved_or_reused_after_expiry(): void
    {
        $token = $this->upload_('video_file', 'a.mp4', $this->bytes('mp4'));
        $forged = base64_encode(json_encode(['value' => base64_encode('palsu')] + json_decode(base64_decode($token), true)));
        $this->project('Animation', ['video_file' => $forged])->assertSessionHasErrors('video_file');
        $this->project('Animation', ['pdf_file' => $token])->assertSessionHasErrors('pdf_file');

        $other = \App\Models\User::factory()->create();
        $this->flushSession();
        $this->actingAs($other)->post('/admin/projects', ['title' => 'o', 'category' => 'Animation', 'status' => 'Published', 'direct' => ['video_file' => $token]])
            ->assertSessionHasErrors('video_file');

        $claim = \Illuminate\Support\Facades\Crypt::decrypt($token);
        $expired = \Illuminate\Support\Facades\Crypt::encrypt(['exp' => time() - 1] + $claim);
        $this->actingAs($this->admin);
        $this->flushSession();
        $this->actingAs($this->admin);
        $this->project('Animation', ['video_file' => $expired])->assertSessionHasErrors('video_file');
        $this->assertSame(0, Project::count());
    }

    public function test_rejected_file_is_removed_from_drive_but_valid_ones_are_kept(): void
    {
        $deleted = fn (string $id) => Http::recorded(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), "/$id"))->count();

        // Isi palsu: file dihapus
        $this->project('Graphic Design', ['thumbnail' => $this->upload_('thumbnail', 'a.png', $this->bytes('php'), 100)])
            ->assertSessionHasErrors('thumbnail');
        $this->assertSame(1, $deleted('id1'));

        // Hanya judul yang salah: file valid dipertahankan untuk dikirim ulang
        $token = $this->upload_('thumbnail', 'b.png', $this->bytes('png'), 100);
        $this->post('/admin/projects', ['title' => '', 'category' => 'Graphic Design', 'status' => 'Published', 'direct' => ['thumbnail' => $token]])
            ->assertSessionHasErrors('title');
        $this->assertSame(0, $deleted('id2'));
        $this->project('Graphic Design', ['thumbnail' => $token])->assertSessionHasNoErrors();

        // Token yang sudah tersimpan dikirim lagi: file tidak boleh terhapus
        $this->project('Graphic Design', ['thumbnail' => $token])->assertSessionHasErrors('thumbnail');
        $this->assertSame(0, $deleted('id2'));
        $this->assertSame(1, DriveFile::where('drive_id', 'id2')->count());
    }

    public function test_gallery_direct_upload_rejects_fake_file_and_survives_publish_and_delete(): void
    {
        $this->actingAs($this->admin);
        $this->project('Graphic Design', [], 'Draft');
        $project = Project::first();
        $url = "/admin/projects/$project->id/media";
        $send = fn (string $type, string $name, string $bytes) => $this->postJson($url, ['type' => $type,
            'direct' => ["media_$type" => $this->upload_("media_$type", $name, $this->bytes($bytes), 100, $url)]]);
        $deleted = fn (string $id) => Http::recorded(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), "/$id"))->count();

        $send('image', 'x.png', 'php')->assertStatus(422);
        $this->assertSame(1, $deleted('id1'));
        $this->assertSame(0, DriveFile::count());

        $send('image', 'a.png', 'png')->assertOk();
        $send('image', 'b.png', 'png')->assertOk();
        $send('video', 'a.mp4', 'mp4')->assertOk();
        $send('video', 'b.mp4', 'mp4')->assertOk();
        $this->assertSame(4, DriveFile::where('disk', 'local')->count());

        $this->save_($project, 'Published', []);
        $this->assertSame(4, DriveFile::where('disk', 'public')->count());
        $this->assertSame(0, DriveFile::where('disk', 'local')->count());
        // Drive tiruan: salinan hasil publish berisi sama dengan aslinya
        foreach ($this->remote as $id => $file) {
            $this->remote[$id.'copy'] = $file;
        }
        foreach ($project->media()->pluck('path') as $path) {
            $this->get("/storage/$path")->assertOk();
        }

        $this->delete("/admin/projects/$project->id")->assertSessionHas('success');
        $this->assertSame(0, DriveFile::count());
    }

    public function test_gallery_cover_swap_replace_and_delete_on_drive(): void
    {
        $this->actingAs($this->admin);
        $this->project('Graphic Design', ['thumbnail' => $this->upload_('thumbnail', 'a.png', $this->bytes('png'), 100)]);
        $project = Project::first();
        $url = "/admin/projects/$project->id/media";
        $send = fn (array $extra = []) => $this->postJson($url, $extra + ['type' => 'image',
            'direct' => ['media_image' => $this->upload_('media_image', 'b.png', $this->bytes('png'), 100, $url)]]);

        $send()->assertOk();
        $this->post("$url/{$project->media()->value('id')}/primary")->assertOk();
        $this->assertSame(['id1', 'id2'], DriveFile::orderBy('id')->pluck('drive_id')->all());

        $send(['replace' => 'primary'])->assertOk(); // id2 (cover) diganti id3
        $this->assertSame(['id1', 'id3'], DriveFile::orderBy('id')->pluck('drive_id')->all());

        $this->deleteJson("$url/primary?type=image")->assertOk(); // id1 naik menjadi cover
        $this->assertSame(['id1'], DriveFile::pluck('drive_id')->all());
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/id3'));

        $this->postJson('/admin/uploads/session', ['field' => 'media_image', 'name' => 'x.png', 'size' => self::MAX + 1])->assertStatus(422);
        $this->postJson('/admin/uploads/session', ['field' => 'media_video', 'name' => 'x.avi', 'size' => 10])->assertStatus(422);
    }

    public function test_guest_cannot_create_session(): void
    {
        $this->postJson('/admin/uploads/session', ['field' => 'video_file', 'name' => 'a.mp4', 'size' => 10])->assertUnauthorized();
    }

    public function test_rejects_oversize_wrong_content_mismatch_and_replay(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/uploads/session', ['field' => 'video_file', 'name' => 'a.mp4', 'size' => self::MAX + 1])->assertStatus(422);
        $this->postJson('/admin/uploads/session', ['field' => 'video_file', 'name' => 'a.php', 'size' => 10])->assertStatus(422);
        $this->project('Animation', ['video_file' => $this->upload_('video_file', 'a.mp4', $this->bytes('php'))])->assertSessionHasErrors('video_file');

        $token = $this->upload_('video_file', 'a.mp4', $this->bytes('mp4'), 100);
        $this->remote['id'.$this->seq][1] = self::MAX + 1;
        $this->project('Animation', ['video_file' => $token])->assertSessionHasErrors('video_file');
        $this->assertSame(0, Project::count());

        $token = $this->upload_('video_file', 'a.mp4', $this->bytes('mp4'));
        $this->project('Animation', ['video_file' => $token])->assertSessionHasNoErrors();
        $this->project('Animation', ['video_file' => $token])->assertSessionHasErrors('video_file');
    }
}
