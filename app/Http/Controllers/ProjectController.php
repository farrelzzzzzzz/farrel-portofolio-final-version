<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\MediaFiles;
use App\Support\Uploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    use \App\Http\Controllers\Concerns\StoresUploads;

    /**
     * Map kategori admin (6 bucket) -> nilai category di tabel projects.
     * Tabel projects sudah berisi: '3D Design', 'Graphic Design',
     * 'Animation', 'UI/UX Design', 'Web Development'.
     */
    public const CATEGORY_MAP = [
        '3d'         => '3D Design',
        'image'      => 'Graphic Design',
        'video'      => 'Animation',
        'figma'      => 'UI/UX Design',
        'web'        => 'Web Development',
        'canva'      => 'Canva',
    ];

    public const CATEGORY_LABELS = [
        '3D Design'       => '3D',
        'Graphic Design'  => 'Image',
        'Animation'       => 'Video',
        'UI/UX Design'    => 'Figma',
        'Web Development' => 'Web',
        'Canva'           => 'Canva',
    ];

    /**
     * Show the admin "edit project" form.
     */
    public function edit(Project $project)
    {
        return view('admin.projects.edit', compact('project'));
    }

    /**
     * Create / store a new portfolio asset.
     * Satu endpoint untuk semua 4 kategori Project (3D, Image, Video, Figma).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'              => 'required|string|max:255',
            'category'           => 'required|string|in:3D Design,Graphic Design,Animation,UI/UX Design,Web Development,Canva',
            'short_description'  => 'nullable|string',
            'description'        => 'nullable|string',
            ...$this->mediaRules(),
            'status'             => 'required|string|in:Published,Draft',
        ], Uploads::messages(), Uploads::attributes());

        $data['slug'] = Str::slug($data['title']);

        // Ensure unique slug
        $base = $data['slug'];
        $i = 1;
        while (Project::where('slug', $data['slug'])->exists()) {
            $data['slug'] = $base . '-' . (++$i);
        }

        $disk = $this->diskFor($data['status']);

        $project = $this->withNewFiles(function (array &$stored) use ($request, $data, $disk) {
            if ($request->hasFile('thumbnail')) {
                $data['thumbnail'] = $this->publicUrl($this->storeUpload($request->file('thumbnail'), 'thumbnails', $stored, $disk));
            }

            if ($request->hasFile('model_file')) {
                $data['model_file'] = $this->storeModelFile($request->file('model_file'), $disk);
                $stored[] = 'models3d/' . basename($data['model_file']);
            }

            if ($request->hasFile('video_file')) {
                $data['video_file'] = $this->publicUrl($this->storeUpload($request->file('video_file'), 'videos', $stored, $disk));
            }

            if ($request->hasFile('pdf_file')) {
                $data['pdf_file'] = $this->publicUrl($this->storeUpload($request->file('pdf_file'), 'project-pdfs', $stored, $disk));
            }

            $data['gallery'] = isset($data['thumbnail']) ? [$data['thumbnail']] : [];

            return Project::create($data);
        });

        $response = redirect()->route('admin.assets', self::filterKey($data['category']))
            ->with('success', 'Aset berhasil disimpan.');

        // Form Tambah memakai alamat ini untuk mengirim gambar/video ke-2 dan seterusnya
        return \App\Models\ProjectMedia::ready() ? $response->with('media_url', route('admin.media.store', $project)) : $response;
    }

    /** Format dan ukuran file. Kewajiban per kategori ditegakkan di form. */
    private function mediaRules(): array
    {
        return [
            'thumbnail'  => 'nullable|image|mimes:jpeg,png,jpg,webp|'.Uploads::rule('thumbnail'),
            'figma_url'  => 'nullable|url:http,https',
            'canva_url'  => 'nullable|url:http,https',
            'model_file' => 'nullable|file|'.Uploads::rule('model_file'),
            'video_file' => 'nullable|mimes:mp4,webm|'.Uploads::rule('video_file'),
            'pdf_file'   => 'nullable|mimes:pdf|'.Uploads::rule('project_pdf'),
        ];
    }

    /** Filter dashboard untuk kategori project. */
    public static function filterKey(?string $category): string
    {
        $key = array_search($category, self::CATEGORY_MAP, true);

        return $key === 'web' ? 'website' : ($key ?: 'all');
    }

    /**
     * Update an existing project.
     */
    public function update(Request $request, Project $project)
    {
        $data = $request->validate([
            'title'              => 'required|string|max:255',
            'category'           => 'required|string|in:3D Design,Graphic Design,Animation,UI/UX Design,Web Development,Canva',
            'short_description'  => 'nullable|string',
            'description'        => 'nullable|string',
            ...$this->mediaRules(),
            'status'             => 'required|string|in:Published,Draft',
        ], Uploads::messages(), Uploads::attributes());

        // Re-slug only if title changed
        if ($project->title !== $data['title']) {
            $base = Str::slug($data['title']);
            $slug = $base;
            $i = 1;
            while (Project::where('slug', $slug)->where('id', '!=', $project->id)->exists()) {
                $slug = $base . '-' . (++$i);
            }
            $data['slug'] = $slug;
        }

        // Urutan aman: simpan file baru, perbarui database, baru bereskan file lama
        $old = $project->mediaValues();
        $disk = $this->diskFor($data['status']);
        $staged = $disk === 'public' ? MediaFiles::stageForPublic($old) : [];

        $save = function (array &$stored) use ($request, $project, $data, $disk) {
            if ($request->hasFile('thumbnail')) {
                $data['thumbnail'] = $this->publicUrl($this->storeUpload($request->file('thumbnail'), 'thumbnails', $stored, $disk));
            }

            if ($request->hasFile('model_file')) {
                $data['model_file'] = $this->storeModelFile($request->file('model_file'), $disk);
                $stored[] = 'models3d/' . basename($data['model_file']);
            }

            if ($request->hasFile('video_file')) {
                $data['video_file'] = $this->publicUrl($this->storeUpload($request->file('video_file'), 'videos', $stored, $disk));
            }

            if ($request->hasFile('pdf_file')) {
                $data['pdf_file'] = $this->publicUrl($this->storeUpload($request->file('pdf_file'), 'project-pdfs', $stored, $disk));
            }

            // gallery berisi salinan URL thumbnail; ikut diganti agar file lama tidak dianggap terpakai
            if (isset($data['thumbnail'])) {
                $previous = $project->getRawOriginal('thumbnail');
                $gallery = array_diff((array) $project->gallery, [$previous]);
                $data['gallery'] = array_values([$data['thumbnail'], ...$gallery]);
            }

            throw_unless($project->update($data), \RuntimeException::class, 'Project gagal disimpan.');
        };

        try {
            $this->withNewFiles($save);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($staged); // database tidak berubah: Draft tetap privat
            throw $e;
        }

        $failed = MediaFiles::sync([...$old, ...$project->refresh()->mediaValues()]);


        return redirect()->route('admin.assets', self::filterKey($data['category']))
            ->with('success', 'Perubahan aset disimpan.' . MediaFiles::note($failed));
    }

    public function destroy(Project $project)
    {
        $files = $project->mediaValues();

        $project->delete();
        $failed = MediaFiles::sync($files); // file yang masih dipakai data lain dipertahankan

        return back()->with('success', 'Aset dihapus.' . MediaFiles::note($failed));
    }

    /** File baru milik Draft langsung disimpan di disk privat. */
    private function diskFor(string $status): string
    {
        if ($status !== 'Draft') {
            return 'public';
        }
        MediaFiles::protectPrivateDisk();

        return 'local';
    }

    /**
     * Convert a stored relative path to a public URL.
     */
    protected function publicUrl(?string $relativePath): ?string
    {
        if (!$relativePath) return null;
        // If already a full URL, leave it alone (legacy data).
        if (preg_match('#^https?://#i', $relativePath)) return $relativePath;
        return asset('storage/' . ltrim($relativePath, '/'));
    }

    /**
     * Store a 3D model file. If it's a .blend and Blender CLI is available,
     * export to GLB. Otherwise store as-is.
     */
    protected function storeModelFile($file, string $disk): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $safeName  = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'model';
        $filename  = time() . '_' . Str::random(8) . '_' . $safeName . '.' . $extension;
        if ($file instanceof \App\Support\DirectUpload) {
            $file->storeAs('models3d', $filename, $disk);

            return asset('storage/models3d/'.$filename);
        }
        $source = $file->getRealPath();
        $blender = config('integrations.blender_path');

        // Konversi .blend memakai file sementara; hanya hasil akhirnya yang disimpan
        if ($extension === 'blend' && $blender && is_file($blender)) {
            $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.Str::random(16);
            copy($source, $base.'.blend');
            $script = "import bpy; bpy.ops.export_scene.gltf(filepath=r'".$base.".glb', export_format='GLB')";
            exec(escapeshellarg($blender).' --background '.escapeshellarg($base.'.blend').' --python-expr '.escapeshellarg($script).' 2>&1', $out, $rc);
            if ($rc === 0 && is_file($base.'.glb')) {
                $source = $base.'.glb';
                $filename = pathinfo($filename, PATHINFO_FILENAME).'.glb';
            }
        }

        $stream = fopen($source, 'r');
        $path = 'models3d/'.$filename;
        $saved = Storage::disk($disk)->writeStream($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        if (isset($base)) {
            @unlink($base.'.blend');
            @unlink($base.'.glb');
        }
        if (! $saved) {
            throw \Illuminate\Validation\ValidationException::withMessages(['model_file' => 'File gagal disimpan.']);
        }

        return asset('storage/'.$path);
    }
}
