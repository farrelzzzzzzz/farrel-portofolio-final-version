<?php

namespace Tests\Feature;

use App\Models\Project;

class StageARegressionTest extends SecureTestCase
{
    public function test_draft_video_url_and_edit_pages(): void
    {
        $video = Project::create(['title' => 'V', 'slug' => 'v', 'category' => 'Animation', 'status' => 'Published',
            'video_file' => 'http://127.0.0.1:8000/storage/videos/a.mp4']);
        Project::create(['title' => 'D', 'slug' => 'd', 'category' => '3D Design', 'status' => 'Draft']);

        $this->get('/project/d')->assertNotFound();
        $this->get('/project/v')->assertOk()->assertSee(asset('storage/videos/a.mp4'))->assertDontSee('127.0.0.1:8000');
        $this->actingAs($this->admin)->get('/project/d')->assertOk();
        $this->get("/admin/projects/{$video->id}/edit")->assertOk();
        $this->put("/admin/projects/{$video->id}", ['title' => 'V2', 'category' => 'Animation', 'status' => 'Published'])
            ->assertSessionHasNoErrors();
        $this->assertSame('V2', $video->fresh()->title);
    }
}
