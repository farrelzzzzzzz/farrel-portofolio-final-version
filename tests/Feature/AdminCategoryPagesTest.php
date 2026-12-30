<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Magazine;
use App\Models\Project;
use App\Models\WebShowcase;

class AdminCategoryPagesTest extends SecureTestCase
{
    private const TYPES = ['3d', 'image', 'video', 'figma', 'canva', 'magazine', 'certificate', 'website'];

    public function test_guest_is_redirected(): void
    {
        foreach (self::TYPES as $type) {
            $this->get("/admin/assets/$type")->assertRedirect(route('login'));
        }
    }

    public function test_empty_categories_show_empty_state_and_matching_form(): void
    {
        $this->actingAs($this->admin);
        foreach (self::TYPES as $type) {
            $this->get("/admin/assets/$type")->assertOk()->assertSee('Belum ada aset')->assertSee('Tambah aset pertama')
                ->assertSee('data-asset-form', false);
        }
    }

    public function test_every_old_asset_appears_only_in_its_category(): void
    {
        $where = [];
        foreach (['3d' => '3D Design', 'image' => 'Graphic Design', 'video' => 'Animation', 'figma' => 'UI/UX Design',
            'canva' => 'Canva', 'website' => 'Web Development', 'other' => 'Kategori Lama'] as $type => $category) {
            foreach (['Published', 'Draft'] as $status) {
                $title = "ASET-$type-$status";
                Project::create(['title' => $title, 'slug' => strtolower($title), 'category' => $category, 'status' => $status]);
                $where[$title] = $type;
            }
        }
        Magazine::forceCreate(['title' => 'ASET-majalah', 'pdf_path' => 'magazines/a.pdf']);
        Certificate::forceCreate(['title' => 'ASET-sertifikat', 'issuer' => 'X', 'date' => '2020-01-01']);
        WebShowcase::forceCreate(['title' => 'ASET-situs', 'url' => 'https://contoh.test', 'description' => '', 'is_published' => true]);
        $where += ['ASET-majalah' => 'magazine', 'ASET-sertifikat' => 'certificate', 'ASET-situs' => 'website'];
        $before = Project::orderBy('id')->get()->toArray();

        $this->actingAs($this->admin);
        foreach ([...self::TYPES, 'other'] as $type) {
            $page = $this->get("/admin/assets/$type")->assertOk()->assertSee('aria-current="page"', false);
            foreach ($where as $title => $home) {
                $home === $type ? $page->assertSee($title) : $page->assertDontSee($title);
            }
        }
        $this->assertSame($before, Project::orderBy('id')->get()->toArray());
        $this->get('/admin/dashboard')->assertOk()->assertSee('ASET-3d-Draft')->assertSee('Lainnya');
        $this->get('/admin/magazines')->assertRedirect(route('admin.assets', 'magazine'));
    }
}
