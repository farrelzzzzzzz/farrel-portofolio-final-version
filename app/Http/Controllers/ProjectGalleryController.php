<?php

namespace App\Http\Controllers;

use App\Models\DriveFile;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Services\MediaFiles;
use App\Services\MediaStream;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Galeri gambar & video per project. Satu file per request agar aman di Vercel. */
class ProjectGalleryController extends Controller
{
    use Concerns\StoresUploads;

    /** tipe => [field upload, folder, aturan] */
    private const TYPES = [
        'image' => ['media_image', 'gallery', 'image|mimes:jpeg,png,jpg,webp', 'thumbnail'],
        'video' => ['media_video', 'videos', 'mimes:mp4,webm', 'video_file'],
    ];

    /** tipe => kolom cover/video utama di tabel projects */
    public const PRIMARY = ['image' => 'thumbnail', 'video' => 'video_file'];

    public function store(Request $request, Project $project)
    {
        $type = $request->validate(['type' => 'required|in:image,video', 'replace' => ['nullable', 'regex:/^(primary|\d+)$/']])['type'];
        [$field, $folder, $rule, $spec] = self::TYPES[$type];
        $request->validate([$field => 'required|'.$rule.'|'.Uploads::rule($spec)], Uploads::messages(), [$field => 'File']);

        $primary = $request->input('replace') === 'primary';

        // Ganti: item harus milik project dan tipe yang sama
        $item = $request->filled('replace') && ! $primary
            ? $project->media()->where('type', $type)->findOrFail($request->integer('replace'))
            : new ProjectMedia(['project_id' => $project->id, 'type' => $type]);
        $old = $primary ? $project->getRawOriginal(self::PRIMARY[$type]) : $item->path;
        abort_if($primary && ! $old, 404);

        $disk = 'public';
        if ($project->status === 'Draft') {
            MediaFiles::protectPrivateDisk();
            $disk = 'local';
        }

        $this->withNewFiles(function (array &$stored) use ($request, $project, $item, $field, $folder, $disk, $type, $primary) {
            $file = $request->file($field);
            $meta = [
                'name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ];
            $path = $this->storeUpload($file, $folder, $stored, $disk);
            if ($primary) {
                $this->setPrimary($project, $type, asset('storage/'.$path));

                return;
            }
            $item->fill($meta + ['path' => $path]);
            if (! $item->exists) {
                $item->sort_order = (int) $project->media()->where('type', $type)->max('sort_order') + 1;
            }
            $item->save();
        });

        MediaFiles::sync([$old]);

        return $this->listing($project, $type);
    }

    public function order(Request $request, Project $project)
    {
        $data = $request->validate(['type' => 'required|in:image,video', 'ids' => 'required|array', 'ids.*' => 'integer|distinct']);
        $own = $project->media()->where('type', $data['type'])->pluck('id');
        abort_unless($own->sort()->values()->all() === collect($data['ids'])->map(fn ($id) => (int) $id)->sort()->values()->all(),
            422, 'Daftar media sudah berubah. Muat ulang halaman.');

        DB::transaction(function () use ($data) {
            foreach (array_values($data['ids']) as $position => $id) {
                ProjectMedia::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return $this->listing($project, $data['type']);
    }

    public function destroy(Project $project, int $media)
    {
        $item = $project->media()->findOrFail($media);
        $item->delete();
        MediaFiles::sync([$item->path]);

        return $this->listing($project, $item->type);
    }

    /** Jadikan item galeri sebagai cover/utama; yang lama menempati posisinya. Tidak ada file dipindah atau dihapus. */
    public function primary(Project $project, int $media)
    {
        $item = $project->media()->findOrFail($media);
        $column = self::PRIMARY[$item->type];
        $old = $project->getRawOriginal($column);
        $url = MediaFiles::key($item->path) ? asset('storage/'.$item->path) : $item->path;

        DB::transaction(function () use ($project, $item, $old, $url, $column) {
            $this->setPrimary($project, $item->type, $url);
            if (! $old) {
                $item->delete();

                return;
            }
            $key = MediaFiles::key($old);
            abort_if(mb_strlen($key ?? $old) > 255, 422, 'Alamat file lama terlalu panjang untuk dipindahkan ke daftar.');
            $file = $key ? (DriveFile::at('public', $key) ?? DriveFile::at('local', $key)) : null;
            $item->update([
                'path' => $key ?? $old,
                'name' => mb_substr($file->name ?? basename($key ?? $old), 0, 200),
                'mime_type' => $file?->mime_type,
                'size' => $file->size ?? 0,
            ]);
        });

        return $this->listing($project->refresh(), $item->type);
    }

    /** Hapus cover/utama: item pertama di daftar naik menggantikannya. Satu-satunya file tidak boleh dihapus. */
    public function destroyPrimary(Request $request, Project $project)
    {
        $type = $request->validate(['type' => 'required|in:image,video'])['type'];
        $old = $project->getRawOriginal(self::PRIMARY[$type]);
        abort_unless($old, 404);
        $next = $project->media()->where('type', $type)->first();
        abort_unless($next, 422, 'Ini satu-satunya file. Gunakan Ganti, atau tambahkan file lain dulu.');

        DB::transaction(function () use ($project, $type, $next) {
            $this->setPrimary($project, $type, MediaFiles::key($next->path) ? asset('storage/'.$next->path) : $next->path);
            $next->delete();
        });
        MediaFiles::sync([$old]);

        return $this->listing($project->refresh(), $type);
    }

    private function setPrimary(Project $project, string $type, string $url): void
    {
        $column = self::PRIMARY[$type];
        $data = [$column => $url];
        // gallery berisi salinan URL thumbnail (lihat ProjectController::update)
        if ($column === 'thumbnail') {
            $data['gallery'] = array_values([$url, ...array_diff((array) $project->gallery, [$project->getRawOriginal($column)])]);
        }
        $project->update($data);
    }

    public function show(int $media)
    {
        abort_unless(ProjectMedia::ready(), 404);
        $item = ProjectMedia::with('project')->findOrFail($media);
        abort_if($item->project->status === 'Draft' && ! auth()->check(), 404);
        $key = MediaFiles::key($item->path);
        $disk = $key ? collect(['local', 'public'])->first(fn ($disk) => Storage::disk($disk)->exists($key)) : null;
        abort_unless($disk, 404);

        return MediaStream::respond(request(), $disk, $key, ['Cache-Control' => 'private, no-store']);
    }

    private function listing(Project $project, string $type)
    {
        return response()->json([
            'html' => view('admin.projects._media-list', compact('project', 'type') + ['items' => $project->media()->where('type', $type)->get()])->render(),
        ]);
    }
}
