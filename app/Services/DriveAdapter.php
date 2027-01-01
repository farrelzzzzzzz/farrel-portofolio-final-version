<?php

namespace App\Services;

use App\Models\DriveFile;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;

/**
 * Disk Laravel di atas Google Drive. Path -> Drive ID disimpan di tabel drive_files.
 * File lama yang belum dimigrasikan tetap dibaca dari folder lokal (legacy).
 */
class DriveAdapter implements FilesystemAdapter
{
    private LocalFilesystemAdapter $legacy;

    public function __construct(private GoogleDrive $drive, private string $disk, string $legacyRoot)
    {
        $this->legacy = new LocalFilesystemAdapter($legacyRoot);
    }

    private function row(string $path): ?DriveFile
    {
        return DriveFile::at($this->disk, $path);
    }

    /**
     * Tentukan folder Google Drive berdasarkan direktori file.
     * Path yang tidak dikenali tetap menggunakan folder utama UJI.
     */
    private function folderForPath(string $path): ?string
    {
        $folders = config('integrations.drive.folders', []);

        if (str_starts_with($path, 'magazines/')) {
            return $folders['magazines'] ?? null;
        }

        if (str_starts_with($path, 'models3d/')) {
            return $folders['models3d'] ?? null;
        }

        if (str_starts_with($path, 'certificates/')) {
            return $folders['certificates'] ?? null;
        }

        if (str_starts_with($path, 'thumbnails/') || str_starts_with($path, 'gallery/')) {
            return $folders['project_images'] ?? null;
        }

        if (str_starts_with($path, 'videos/')) {
            return $folders['videos'] ?? null;
        }

        return null;
    }

    public function fileExists(string $path): bool
    {
        return $this->row($path) !== null || $this->legacy->fileExists($path);
    }

    public function directoryExists(string $path): bool
    {
        return DriveFile::where('disk', $this->disk)->where('path', 'like', rtrim($path, '/').'/%')->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);
        $this->writeStream($path, $stream, $config);
        fclose($stream);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        try {
            $mime = (new ExtensionMimeTypeDetector)->detectMimeTypeFromPath($path) ?? 'application/octet-stream';
            $old = $this->row($path);
            if ($old) {
                // Update konten file Drive pada ID yang sama; tidak membuat duplikat.
                $data = $this->drive->replace($old, $contents, $mime);
                $old->update($data);
            } else {
                $data = $this->drive->put($contents, basename($path), $mime, $this->folderForPath($path));
                $this->drive->record(['disk' => $this->disk, 'path' => $path] + $data);
            }
        } catch (\Throwable $e) {
            report($e);
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function readStream(string $path)
    {
        if (! $row = $this->row($path)) {
            return $this->legacy->readStream($path);
        }
        try {
            $body = $this->drive->download($row)->getBody();
            $stream = tmpfile();
            while (! $body->eof()) {
                fwrite($stream, $body->read(1048576));
            }
            rewind($stream);

            return $stream;
        } catch (\Throwable $e) {
            report($e);
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    public function read(string $path): string
    {
        return (string) stream_get_contents($this->readStream($path));
    }

    public function delete(string $path): void
    {
        $row = $this->row($path);
        if ($row && ! $this->drive->delete($row)) {
            throw \League\Flysystem\UnableToDeleteFile::atLocation($path);
        }
        // Salinan lama ikut dihapus agar file yang dihapus admin tidak muncul lagi
        if ($this->legacy->fileExists($path)) {
            $this->legacy->delete($path);
        }
    }

    public function deleteDirectory(string $path): void
    {
        DriveFile::where('disk', $this->disk)->where('path', 'like', rtrim($path, '/').'/%')->get()
            ->each(fn ($row) => $this->delete($row->path));
    }

    public function createDirectory(string $path, Config $config): void {}

    public function setVisibility(string $path, string $visibility): void {}

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, $this->disk === 'public' ? 'public' : 'private');
    }

    private function meta(string $path): FileAttributes
    {
        if (! $row = $this->row($path)) {
            return new FileAttributes($path, $this->legacy->fileSize($path)->fileSize(), null,
                $this->legacy->lastModified($path)->lastModified(), $this->legacy->mimeType($path)->mimeType());
        }

        return new FileAttributes($path, (int) $row->size, null, $row->updated_at->timestamp, $row->mime_type);
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->meta($path);
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->meta($path);
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->meta($path);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = $path === '' ? '' : rtrim($path, '/').'/';
        foreach (DriveFile::where('disk', $this->disk)->where('path', 'like', $prefix.'%')->cursor() as $row) {
            $rest = substr($row->path, strlen($prefix));
            if (! $deep && str_contains($rest, '/')) {
                yield new DirectoryAttributes($prefix.strtok($rest, '/'));
            } else {
                yield new FileAttributes($row->path, (int) $row->size);
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $stream = $this->readStream($source);
        $this->writeStream($destination, $stream, $config);
        if (is_resource($stream)) {
            fclose($stream);
        }
    }
}
