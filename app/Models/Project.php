<?php

namespace App\Models;

use App\Models\Concerns\ResolvesLocalMediaUrl;
use App\Services\MediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use ResolvesLocalMediaUrl;

    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'short_description',
        'description',
        'thumbnail',
        'gallery',
        'figma_url',
        'canva_url',
        'model_file',
        'video_file',
        'pdf_file',
        'status',
        'views',
    ];

    protected $casts = [
        'gallery' => 'array',
    ];

    public function media()
    {
        return $this->hasMany(ProjectMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Media galeri satu tipe ('image' atau 'video'). */
    public function galleryOf(string $type)
    {
        return ProjectMedia::ready() ? $this->media->where('type', $type)->values() : collect();
    }

    public function getThumbnailAttribute(?string $value): ?string
    {
        return $this->projectMediaUrl('thumbnail', $value);
    }

    public function getModelFileAttribute(?string $value): ?string
    {
        return $this->projectMediaUrl('model_file', $value);
    }

    public function getVideoFileAttribute(?string $value): ?string
    {
        return $this->projectMediaUrl('video_file', $value);
    }

    public function getPdfFileAttribute(?string $value): ?string
    {
        return $this->projectMediaUrl('pdf_file', $value);
    }

    /** Semua nilai file milik project ini, apa adanya dari database. */
    public function mediaValues(): array
    {
        $gallery = json_decode((string) $this->getRawOriginal('gallery'), true);

        return array_values(array_filter([
            $this->getRawOriginal('thumbnail'),
            $this->getRawOriginal('model_file'),
            $this->getRawOriginal('video_file'),
            $this->getRawOriginal('pdf_file'),
            ...(is_array($gallery) ? $gallery : []),
            ...(ProjectMedia::ready() ? $this->media()->pluck('path')->all() : []),
        ], 'is_string'));
    }

    /** Draft: URL berautentikasi. Selain itu: URL publik seperti sebelumnya. */
    private function projectMediaUrl(string $field, ?string $value): ?string
    {
        if (($this->attributes['status'] ?? null) === 'Draft' && $this->getKey() && ($key = MediaFiles::key($value))) {
            return route('media.project', [$this->getKey(), $field, basename($key)]);
        }

        return $this->resolveMediaUrl($value);
    }

    public function getFigmaUrlAttribute(?string $value): ?string
    {
        return $this->webUrlOrNull($value);
    }

    public function getCanvaUrlAttribute(?string $value): ?string
    {
        return $this->webUrlOrNull($value);
    }
}
