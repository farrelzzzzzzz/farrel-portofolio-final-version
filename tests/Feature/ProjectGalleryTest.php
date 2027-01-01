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

    public function test_edit_page_shows_both_sections(): void
    {
        $p = $this->project();
        $this->actingAs($this->admin)->get("/admin/projects/{$p->id}/edit")->assertOk()->assertSee('Images')->assertSee('Videos');
    }
}
