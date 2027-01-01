<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProjectGalleryTest extends SecureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function project(string $status = 'Published', string $slug = 'a'): Project
    {
        return Project::create(['title' => $slug, 'slug' => $slug, 'category' => 'Graphic Design', 'status' => $status]);
    }

    private function add(Project $p, string $type = 'image', array $extra = [])
    {
        $file = $type === 'image' ? UploadedFile::fake()->image('a.jpg')
            : $this->realFile('a.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));

        return $this->actingAs($this->admin)->postJson("/admin/projects/{$p->id}/media", ['type' => $type, "media_$type" => $file] + $extra);
    }

    public function test_add_order_replace_delete_and_separate_types(): void
    {
        $p = $this->project();
        $this->add($p)->assertOk();
        $this->add($p)->assertOk();
        $this->add($p, 'video')->assertOk();
        [$one, $two] = $p->media()->where('type', 'image')->get()->all();
        $this->assertSame(1, $p->media()->where('type', 'video')->count());

        $url = "/admin/projects/{$p->id}/media";
        $this->putJson("$url/order", ['type' => 'image', 'ids' => [$two->id, $one->id]])->assertOk();
        $this->assertSame([$two->id, $one->id], $p->media()->where('type', 'image')->pluck('id')->all());

        $this->add($p, 'image', ['replace' => $one->id])->assertOk();
        Storage::disk('public')->assertMissing($one->path);
        Storage::disk('public')->assertExists($one->refresh()->path);

        $this->deleteJson("$url/{$two->id}")->assertOk();
        Storage::disk('public')->assertMissing($two->path);
        $this->get('/project/a')->assertOk()->assertSee('pg-stage', false)->assertSee($one->path);
    }

    public function test_media_cannot_cross_projects_or_types(): void
    {
        $a = $this->project();
        $b = $this->project('Published', 'b');
        $this->add($a)->assertOk();
        $id = ProjectMedia::first()->id;
        $this->deleteJson("/admin/projects/{$b->id}/media/$id")->assertNotFound();
        $this->add($b, 'image', ['replace' => $id])->assertNotFound();
        $this->add($a, 'video', ['replace' => $id])->assertNotFound();
        $this->actingAs($this->admin)->postJson("/admin/projects/{$a->id}/media",
            ['type' => 'video', 'media_video' => UploadedFile::fake()->image('a.jpg')])->assertStatus(422);
    }

    public function test_guest_cannot_manage_and_draft_stays_private(): void
    {
        $p = $this->project('Draft');
        $this->postJson("/admin/projects/{$p->id}/media", [])->assertUnauthorized();
        $this->add($p)->assertOk();
        $m = ProjectMedia::first();
        Storage::disk('local')->assertExists($m->path);
        Storage::disk('public')->assertMissing($m->path);
        auth()->logout();
        $this->get("/media/gallery/{$m->id}")->assertNotFound();
    }

    public function test_publish_keeps_media_and_project_delete_removes_it(): void
    {
        $p = $this->project('Draft');
        $this->add($p)->assertOk();
        $path = ProjectMedia::first()->path;
        $this->put("/admin/projects/{$p->id}", ['title' => 'a', 'category' => 'Graphic Design', 'status' => 'Published'])->assertRedirect();
        Storage::disk('public')->assertExists($path);
        $this->delete("/admin/projects/{$p->id}")->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertSame(0, ProjectMedia::count());
    }

    public function test_cover_and_primary_video_can_be_chosen_replaced_and_deleted(): void
    {
        foreach (['image' => 'thumbnail', 'video' => 'video_file'] as $type => $column) {
            $p = $this->project('Published', $type);
            Storage::disk('public')->put("lama/$type", 'x');
            Storage::disk('public')->put($old = ($type === 'image' ? 'thumbnails/lama.jpg' : 'videos/lama.mp4'), 'lama');
            $p->update([$column => asset("storage/$old")]);
            $url = "/admin/projects/{$p->id}/media";
            $this->add($p, $type)->assertOk();
            $item = $p->media()->first();
            $new = $item->path;

            // Pilih utama: posisi bertukar, tidak ada file terhapus
            $this->post("$url/{$item->id}/primary")->assertOk();
            $this->assertStringEndsWith($new, $p->refresh()->$column);
            $this->assertSame($old, $item->refresh()->path);
            Storage::disk('public')->assertExists([$old, $new]);

            // Ganti utama: file utama sebelumnya saja yang dihapus
            $this->add($p, $type, ['replace' => 'primary'])->assertOk();
            Storage::disk('public')->assertMissing($new);
            Storage::disk('public')->assertExists($old);
            $replaced = \App\Services\MediaFiles::key($p->refresh()->getRawOriginal($column));

            // Hapus utama: item berikutnya naik; satu-satunya file ditolak
            $this->deleteJson("$url/primary?type=$type")->assertOk();
            Storage::disk('public')->assertMissing($replaced);
            $this->assertStringEndsWith($old, $p->refresh()->$column);
            $this->assertSame(0, $p->media()->count());
            $this->deleteJson("$url/primary?type=$type")->assertStatus(422);
            Storage::disk('public')->assertExists($old);
        }
    }

    public function test_legacy_external_cover_is_preserved_and_cover_of_other_project_is_untouchable(): void
    {
        $a = $this->project();
        $b = $this->project('Published', 'b');
        $a->update(['thumbnail' => 'https://images.unsplash.com/lama']);
        $this->get('/project/a')->assertOk()->assertSee('https://images.unsplash.com/lama');
        $this->add($a)->assertOk();
        $item = ProjectMedia::first();
        $this->post("/admin/projects/{$b->id}/media/{$item->id}/primary")->assertNotFound();

        $this->post("/admin/projects/{$a->id}/media/{$item->id}/primary")->assertOk();
        $this->assertSame('https://images.unsplash.com/lama', $item->refresh()->url($a));
        $this->get('/project/a')->assertOk()->assertSee('https://images.unsplash.com/lama');
    }

    public function test_draft_cover_stays_private_and_guest_cannot_change_it(): void
    {
        $p = $this->project('Draft');
        $this->add($p)->assertOk();
        $this->add($p)->assertOk();
        [$first, $second] = $p->media()->get()->all();
        $this->post("/admin/projects/{$p->id}/media/{$first->id}/primary")->assertOk();
        $url = $p->refresh()->thumbnail;
        $this->assertStringContainsString('/media/projects/', $url);
        $this->get($url)->assertOk();
        auth()->logout();
        $this->flushSession();
        $this->get($url)->assertNotFound();
        $this->postJson("/admin/projects/{$p->id}/media/{$second->id}/primary")->assertUnauthorized();
        $this->deleteJson("/admin/projects/{$p->id}/media/primary?type=image")->assertUnauthorized();
    }

    public function test_add_form_allows_many_files_and_returns_upload_address(): void
    {
        $this->actingAs($this->admin);
        foreach (['image' => 'media="image"', 'video' => 'media="video"'] as $page => $attribute) {
            $this->get("/admin/assets/$page")->assertOk()->assertSee("multiple data-$attribute", false);
        }
        $response = $this->withHeaders(['X-Upload-Token' => 'token-uji-123'])->post('/admin/projects',
            ['title' => 'baru', 'category' => 'Graphic Design', 'status' => 'Published', 'thumbnail' => $this->png()]);
        $response->assertOk()->assertJson(['media_url' => route('admin.media.store', Project::firstWhere('slug', 'baru'))]);
    }

    public function test_edit_page_shows_both_sections(): void
    {
        $p = $this->project();
        $this->actingAs($this->admin)->get("/admin/projects/{$p->id}/edit")->assertOk()->assertSee('Images')->assertSee('Videos');
    }
}
