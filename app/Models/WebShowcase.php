<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebShowcase extends Model
{
    protected $fillable = ['title', 'description', 'url', 'technologies', 'is_published', 'embeddable', 'thumbnail_id',
        'category', 'meta_title', 'thumbnail_status', 'thumbnail_source', 'sort_order'];

    protected $casts = ['is_published' => 'boolean', 'embeddable' => 'boolean'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->latest();
    }

    public function thumbnail()
    {
        return $this->belongsTo(DriveFile::class, 'thumbnail_id');
    }
}
