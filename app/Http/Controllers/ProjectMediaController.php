<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\MediaFiles;
use Illuminate\Support\Facades\Storage;

/** File project Draft hanya dilayani lewat sini, dengan pemeriksaan login. */
class ProjectMediaController extends Controller
{
    public function show(Project $project, string $field, string $name)
    {
        // 404 (bukan redirect) agar keberadaan Draft tidak terungkap
        abort_if($project->status === 'Draft' && ! auth()->check(), 404);

        $key = MediaFiles::key($project->getRawOriginal($field));
        abort_unless($key && basename($key) === $name, 404);
        abort_if(preg_match('#\.(php\d*|phtml|phar|html?|xhtml|svg|js)$#i', $key) === 1, 404);

        // Fallback ke "public" untuk Draft lama yang belum dipindahkan
        $disk = collect(['local', 'public'])->first(fn ($disk) => Storage::disk($disk)->exists($key));
        abort_unless($disk, 404);

        return \App\Services\MediaStream::respond(request(), $disk, $key, ['Cache-Control' => 'private, no-store']);
    }
}
