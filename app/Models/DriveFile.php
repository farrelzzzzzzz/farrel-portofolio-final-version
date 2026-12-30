<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriveFile extends Model
{
    public static function at(string $disk, string $path): ?self
    {
        return static::where('disk', $disk)->where('path', $path)->first();
    }

    protected $fillable = ['disk', 'path', 'md5', 'drive_id', 'name', 'mime_type', 'size', 'url'];
}
