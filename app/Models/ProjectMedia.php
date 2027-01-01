<?php

namespace App\Models;

use App\Services\MediaFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ProjectMedia extends Model
{
    protected $table = 'project_media';

    protected $fillable = ['project_id', 'type', 'path', 'name', 'mime_type', 'size', 'sort_order'];

    /** Aman bila kode ter-deploy sebelum migration dijalankan. */
    public static function ready(): bool
    {
        return once(fn () => Schema::hasTable('project_media'));
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function url(Project $project): string
    {
        $key = MediaFiles::key($this->path);
        // Bekas cover lama berupa URL luar atau file bawaan public/: dipakai apa adanya
        if (! $key) {
            return $this->path;
        }

        return $project->status === 'Draft' ? route('media.gallery', $this->id) : asset('storage/'.$this->path);
    }
}
