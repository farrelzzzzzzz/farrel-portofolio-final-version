<?php

namespace App\Support;

use App\Services\GoogleDrive;
use Illuminate\Http\UploadedFile;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;

/**
 * File yang SUDAH ada di Google Drive. Berkas sementara hanya berisi 64 KB pertama
 * (cukup untuk deteksi MIME); ukuran dan metadata berasal dari Drive.
 */
class DirectUpload extends UploadedFile
{
    public function __construct(string $head, public readonly array $attributes)
    {
        parent::__construct($head, $attributes['name'], null, null, true);
    }

    public function getSize(): int
    {
        return $this->attributes['size'];
    }

    /** Tidak mengunggah ulang: cukup catat path -> Drive ID. */
    public function storeAs($path, $name = null, $options = [])
    {
        $disk = is_string($options) ? $options : ($options['disk'] ?? config('filesystems.default'));
        $target = trim($path.'/'.$name, '/');
        $mime = (new ExtensionMimeTypeDetector)->detectMimeTypeFromPath($target) ?? 'application/octet-stream';

        app(GoogleDrive::class)->record(['disk' => $disk, 'path' => $target, 'mime_type' => $mime] + $this->attributes);

        return $target;
    }

    public function store($path = '', $options = [])
    {
        return $this->storeAs($path, $this->hashName(), $options);
    }
}
