<?php

namespace App\Http\Controllers;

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

    public function store(Request $request, Project $project)
    {
        $type = $request->validate(['type' => 'required|in:image,video', 'replace' => 'nullable|integer'])['type'];
        [$field, $folder, $rule, $spec] = self::TYPES[$type];
        $request->validate([$field => 'required|'.$rule.'|'.Uploads::rule($spec)], Uploads::messages(), [$field => 'File']);

        // Ganti: item harus milik project dan tipe yang sama
        $item = $request->filled('replace')
            ? $project->media()->where('type', $type)->findOrFail($request->integer('replace'))
            : new ProjectMedia(['project_id' => $project->id, 'type' => $type]);
        $old = $item->path;

        $disk = 'public';
        if ($project->status === 'Draft') {
            MediaFiles::protectPrivateDisk();
            $disk = 'local';
        }

        $this->withNewFiles(function (array &$stored) use ($request, $project, $item, $field, $folder, $disk, $type) {
            $file = $request->file($field);
            $meta = [
                'name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ];
            $item->fill($meta + ['path' => $this->storeUpload($file, $folder, $stored, $disk)]);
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
