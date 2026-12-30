<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\WebShowcase;

class ArchiveWebsiteTest extends SecureTestCase
{
    public function test_archive_filters_show_old_projects_and_published_websites(): void
    {
        foreach (['UI/UX Design', 'Graphic Design', '3D Design', 'Animation', 'Web Development', 'Canva'] as $i => $cat) {
            Project::create(['title' => "Lama $i", 'slug' => "lama-$i", 'category' => $cat, 'status' => 'Published']);
        }
        foreach (['Situs Tayang' => true, 'Situs Draf' => false] as $title => $published) {
            WebShowcase::create(['title' => $title, 'description' => '', 'url' => 'https://contoh.test', 'is_published' => $published]);
        }
        $titles = fn ($r, $key) => $r->viewData($key)->pluck('title')->sort()->values()->all();

        $all = $this->get('/')->assertOk()->assertDontSee('Situs Draf');
        $this->assertCount(6, $all->viewData('projects'));
        $this->assertSame(['Situs Tayang'], $titles($all, 'archiveSites'));
        $this->assertSame(['Situs Tayang'], $titles($all, 'websites'));

        foreach (['UI/UX Design', 'Graphic Design', '3D Design', 'Animation', 'Web Development', 'Canva'] as $i => $cat) {
            $r = $this->get('/?category='.urlencode($cat))->assertOk();
            $this->assertSame(["Lama $i"], $titles($r, 'projects'));
            $this->assertCount($cat === 'Web Development' ? 1 : 0, $r->viewData('archiveSites'));
        }
        $this->assertCount(0, $this->get('/?category=Magazine')->assertOk()->viewData('archiveSites'));
        $this->assertSame(6, Project::count());
    }
}
