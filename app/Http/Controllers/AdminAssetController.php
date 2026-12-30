<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Magazine;
use App\Models\Project;
use App\Models\WebShowcase;

/** Daftar aset per kategori. Hanya membaca; simpan/hapus tetap oleh controller masing-masing. */
class AdminAssetController extends Controller
{
    // [judul, kategori project untuk form tambah]
    private const PAGES = [
        '3d' => ['3D Design', '3D Design'], 'image' => ['Images', 'Graphic Design'], 'video' => ['Videos', 'Animation'],
        'figma' => ['Figma', 'UI/UX Design'], 'canva' => ['Canva', 'Canva'], 'magazine' => ['Magazines', null],
        'certificate' => ['Certificates', null], 'website' => ['Website Showcase', null], 'other' => ['Lainnya', null],
    ];

    public function __invoke(string $type)
    {
        [$title, $category] = self::PAGES[$type];

        // Pengelompokan sama dengan Dashboard: Web Development masuk Website, kategori tak dikenal ke Lainnya
        $key = $type === 'other' ? 'all' : $type;
        $projects = Project::latest()->get()->filter(fn ($p) => ProjectController::filterKey($p->category) === $key);
        $magazines = $type === 'magazine' ? Magazine::latest()->get() : collect();
        $certificates = $type === 'certificate' ? Certificate::latest()->get() : collect();
        $websites = $type === 'website' ? WebShowcase::with('thumbnail')->ordered()->get() : collect();

        $count = $projects->count() + $magazines->count() + $certificates->count() + $websites->count();
        $hasStatus = $category !== null || in_array($type, ['website', 'other'], true);

        return view('admin.assets.index', compact(
            'type', 'title', 'category', 'projects', 'magazines', 'certificates', 'websites', 'count', 'hasStatus'
        ));
    }
}
