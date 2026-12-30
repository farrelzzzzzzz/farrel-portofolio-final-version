<?php

namespace Tests\Feature;

use App\Models\WebShowcase;
use App\Services\SafeHttp;
use App\Services\WebsitePreview;

class WebsiteLinksTest extends SecureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(SafeHttp::class, new class extends SafeHttp {
            protected function resolve(string $host): array { return ['93.184.216.34']; }
        });
        $this->mock(WebsitePreview::class, function ($m) {
            $m->shouldReceive('inspect')->andReturnUsing(fn ($url) => ['url' => $url, 'title' => null, 'description' => null, 'embeddable' => null, 'error' => '']);
            $m->shouldReceive('thumbnail')->andReturn(null);
        });
    }

    private function site(array $extra = []): WebShowcase
    {
        return WebShowcase::create($extra + ['title' => 'Situs Uji', 'description' => '', 'url' => 'https://contoh.test', 'is_published' => true]);
    }

    public function test_add_edit_toggle_delete(): void
    {
        $this->actingAs($this->admin)->post('/admin/web-showcase', ['title' => 'Baru', 'url' => 'https://baru.test', 'sort_order' => 2])->assertSessionHasNoErrors();
        $site = WebShowcase::sole();
        $this->assertFalse($site->is_published);
        $this->assertEquals(2, $site->sort_order);

        $this->put("/admin/web-showcase/{$site->id}", ['title' => 'Ubah', 'url' => 'https://ubah.test', 'description' => 'D'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('web_showcases', ['title' => 'Ubah', 'url' => 'https://ubah.test', 'description' => 'D', 'sort_order' => 2]);

        $this->patch("/admin/web-showcase/{$site->id}/toggle");
        $this->assertTrue($site->fresh()->is_published);

        $this->delete("/admin/web-showcase/{$site->id}");
        $this->assertDatabaseCount('web_showcases', 0);
    }

    public function test_validation(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,x', 'ftp://a.test', 'bukan-url'] as $url) {
            $this->actingAs($this->admin)->post('/admin/web-showcase', ['title' => 'X', 'url' => $url])->assertSessionHasErrors('url');
        }
        $this->post('/admin/web-showcase', ['url' => 'https://a.test'])->assertSessionHasErrors('title');
        $this->assertDatabaseCount('web_showcases', 0);
    }

    public function test_public_shows_only_published(): void
    {
        $this->site(['title' => 'Tampil Publik']);
        $this->site(['title' => 'Rahasia Draft', 'is_published' => false]);
        $this->get('/')->assertOk()->assertSee('My Websites')->assertSee('Tampil Publik')->assertDontSee('Rahasia Draft');
    }

    public function test_guest_cannot_crud(): void
    {
        $id = $this->site()->id;
        $this->post('/admin/web-showcase', [])->assertRedirect('/admin/login');
        $this->put("/admin/web-showcase/$id", [])->assertRedirect('/admin/login');
        $this->patch("/admin/web-showcase/$id/toggle")->assertRedirect('/admin/login');
        $this->delete("/admin/web-showcase/$id")->assertRedirect('/admin/login');
        $this->assertDatabaseCount('web_showcases', 1);
    }

    public function test_dashboard_stats_and_filter(): void
    {
        $this->site();
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['website'] === 1 && $s['total'] === 1)
            ->assertSee('data-type="website"', false)->assertSee("filterAssets('website')", false)->assertSee('modal-website');
    }
}
