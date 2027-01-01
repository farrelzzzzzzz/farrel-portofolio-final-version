<?php

namespace App\Services;

use App\Models\DriveFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Satu pintu untuk siklus hidup file upload.
 *
 * - Key = path relatif, mis. "videos/abc.mp4" atau "uploads/umkm/abc.png".
 * - File tanpa rujukan dihapus; file yang masih dirujuk data lain dipertahankan.
 * - File yang HANYA dirujuk project Draft disimpan di disk privat ("local").
 *
 * sync() hanya dipanggil untuk file milik record yang baru saja berubah,
 * SETELAH database berhasil diperbarui. Tidak pernah memindai lalu menghapus isi folder.
 */
class MediaFiles
{
    private const DISK_KEY = '#^(thumbnails|gallery|videos|models3d|project-pdfs|certificates|magazines)/[^?\#]+$#';

    private const UMKM_KEY = '#^uploads/umkm/[^/?\#]+$#';

    /** Key file milik aplikasi ini, atau null (URL eksternal, asset bawaan, kosong). */
    public static function key(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            $host = strtolower((string) parse_url($value, PHP_URL_HOST));
            $ownHosts = array_filter([
                'localhost', '127.0.0.1', '[::1]',
                strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
                strtolower((string) request()?->getHost()),
            ]);
            // parse_url() tidak dipakai untuk path karena nama file lama bisa berisi spasi atau "#"
            if (! in_array($host, $ownHosts, true)
                || ! preg_match('#^https?://[^/]+/(?:.*?/)?(?:storage/(.+)|(uploads/umkm/.+))$#i', $value, $m)) {
                return null;
            }
            $path = $m[2] ?? $m[1];
        } else {
            // Path berawalan "/" selain /storage dan /uploads adalah asset bawaan di public/
            if (str_starts_with($value, '/') && ! preg_match('#^/(storage|uploads)/#', $value)) {
                return null;
            }
            $path = preg_replace('#^storage/#', '', ltrim($value, '/'));
        }

        $path = rawurldecode($path);

        if (str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        return preg_match(self::DISK_KEY, $path) || preg_match(self::UMKM_KEY, $path) ? $path : null;
    }

    /**
     * Terapkan keadaan database saat ini ke file-file tersebut.
     * Mengembalikan daftar key yang gagal diproses (dicatat di log).
     *
     * @param  iterable<?string>  $values
     * @return string[]
     */
    public static function sync(iterable $values): array
    {
        $keys = [];
        foreach ($values as $value) {
            if ($key = self::key($value)) {
                $keys[$key] = true;
            }
        }
        if (! $keys) {
            return [];
        }

        $failed = [];
        try {
            $references = self::references();
        } catch (\Throwable $e) {
            report($e);

            return array_keys($keys); // ragu = jangan hapus apa pun
        }

        foreach (array_keys($keys) as $key) {
            try {
                $isPublic = self::visibility($key, $references);
                $ok = str_starts_with($key, 'uploads/')
                    ? ($isPublic !== null || (self::remove('public', $key) && (! is_file(public_path($key)) || @unlink(public_path($key)))))
                    : match ($isPublic) {
                        null => self::remove('public', $key) && self::remove('local', $key),
                        true => self::move('local', 'public', $key),
                        false => self::move('public', 'local', $key),
                    };
            } catch (\Throwable $e) {
                report($e);
                $ok = false;
            }

            if (! $ok) {
                $failed[] = $key;
                logger()->warning('MediaFiles: file belum bisa dihapus/dipindahkan', ['file' => $key]);
            }
        }

        return $failed;
    }

    /**
     * Sebelum project dipublikasikan: salin (bukan pindah) file privat ke disk publik.
     * Mengembalikan key yang baru disalin, untuk dibuang jika database gagal.
     *
     * @return string[]
     */
    public static function stageForPublic(iterable $values): array
    {
        $staged = [];
        foreach ($values as $value) {
            $key = self::key($value);
            if (! $key || Storage::disk('public')->exists($key) || ! Storage::disk('local')->exists($key)) {
                continue;
            }
            if (! self::copy('local', 'public', $key)) {
                Storage::disk('public')->delete($staged);
                throw \Illuminate\Validation\ValidationException::withMessages(
                    ['status' => 'File gagal disiapkan untuk publikasi. Project tidak diubah.']
                );
            }
            $staged[] = $key;
        }

        return $staged;
    }

    /** Lapisan tambahan untuk Apache bila document root-nya folder project. */
    public static function protectPrivateDisk(): void
    {
        if (config('filesystems.disks.local.driver') === 'local' && ! Storage::disk('local')->exists('.htaccess')) {
            Storage::disk('local')->put('.htaccess', "Require all denied\n");
        }
    }

    public static function note(array $failed): string
    {
        return $failed ? ' Perhatian: ' . count($failed) . ' file belum bisa dihapus/dipindahkan, periksa log.' : '';
    }

    /** true = harus publik, false = privat (hanya Draft), null = tidak dirujuk. */
    public static function visibility(string $key, ?array $references = null): ?bool
    {
        $result = null;
        foreach ($references ?? self::references() as [$text, $isPublic]) {
            if (str_contains($text, $key)) {
                if ($isPublic) {
                    return true;
                }
                $result = false;
            }
        }

        return $result;
    }

    /** Semua kolom yang dapat merujuk file: [teks, boleh publik]. */
    public static function references(): array
    {
        $columns = [
            'projects' => ['thumbnail', 'gallery', 'model_file', 'video_file', 'pdf_file', 'short_description', 'description'],
            'certificates' => ['image', 'pdf_file'],
            'magazines' => ['pdf_path', 'cover_image_path', 'description'],
            'umkm_products' => ['image', 'description'],
        ];

        $references = [];
        if (\App\Models\ProjectMedia::ready()) {
            $rows = DB::table('project_media')->join('projects', 'projects.id', '=', 'project_media.project_id')
                ->select('project_media.path', 'projects.status')->cursor();
            foreach ($rows as $row) {
                $references[] = [$row->path, $row->status !== 'Draft'];
            }
        }
        foreach ($columns as $table => $names) {
            $select = $table === 'projects' ? [...$names, 'status'] : $names;
            foreach (DB::table($table)->select($select)->cursor() as $row) {
                $public = $table !== 'projects' || $row->status !== 'Draft';
                foreach ($names as $name) {
                    $text = (string) $row->$name;
                    if ($name === 'gallery') {
                        $text = implode("\n", array_filter((array) json_decode($text, true), 'is_string'));
                    }
                    if ($text !== '') {
                        $references[] = [rawurldecode($text), $public];
                    }
                }
            }
        }

        return $references;
    }

    private static function move(string $from, string $to, string $key): bool
    {
        if (! Storage::disk($from)->exists($key)) {
            return true;
        }
        // File di Drive cukup dipindahkan penandanya, tanpa unggah ulang
        if (config('filesystems.disks.public.driver') === 'gdrive' && ($row = DriveFile::at($from, $key))) {
            if (! DriveFile::at($to, $key)) {
                $row->update(['disk' => $to]);
            }

            return self::remove($from, $key);
        }
        if ($to === 'local') {
            self::protectPrivateDisk();
        }

        return self::copy($from, $to, $key) && self::remove($from, $key);
    }

    /** Salin secara stream dan pastikan ukurannya sama. File sumber tidak disentuh. */
    private static function copy(string $from, string $to, string $key): bool
    {
        $source = Storage::disk($from);
        $target = Storage::disk($to);

        if ($target->exists($key) && $target->size($key) === $source->size($key)) {
            return true;
        }

        if (config('filesystems.disks.public.driver') === 'gdrive' && ($row = DriveFile::at($from, $key))) {
            $drive = app(GoogleDrive::class);
            $id = $drive->copy($row);
            $drive->record(['disk' => $to, 'path' => $key, 'drive_id' => $id] + $row->only('name', 'mime_type', 'size', 'md5'));

            return true;
        }

        $stream = $source->readStream($key);
        if (! $stream) {
            return false;
        }
        $written = $target->writeStream($key, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        clearstatcache();

        if (! $written || $target->size($key) !== $source->size($key)) {
            $target->delete($key);

            return false;
        }

        return true;
    }

    private static function remove(string $disk, string $key): bool
    {
        return ! Storage::disk($disk)->exists($key) || Storage::disk($disk)->delete($key);
    }
}
