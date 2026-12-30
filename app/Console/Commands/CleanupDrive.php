<?php

namespace App\Console\Commands;

use App\Models\DriveFile;
use App\Models\WebShowcase;
use App\Services\GoogleDrive;
use App\Services\MediaFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Ulangi penghapusan yang dulu gagal: metadata Drive yang sudah tidak dirujuk data mana pun. */
class CleanupDrive extends Command
{
    protected $signature = 'drive:cleanup {--apply : Hapus (tanpa opsi ini hanya daftar)} {--hours=1 : Abaikan file yang lebih baru dari ini}';

    protected $description = 'Bersihkan file Google Drive yang tidak lagi dirujuk.';

    public function handle(GoogleDrive $drive): int
    {
        $references = MediaFiles::references();
        $thumbnails = WebShowcase::whereNotNull('thumbnail_id')->pluck('thumbnail_id')->flip();
        $found = $failed = 0;

        foreach (DriveFile::where('updated_at', '<=', now()->subHours((int) $this->option('hours')))->lazyById() as $file) {
            if ($file->path === null) {
                $unused = ! $thumbnails->has($file->id);
            } else {
                // Path di luar pola upload aplikasi tidak disentuh
                $unused = MediaFiles::key($file->path) === $file->path
                    && MediaFiles::visibility($file->path, $references) === null;
            }
            if (! $unused) {
                continue;
            }

            $found++;
            $this->line(($file->disk ?? 'showcase').': '.($file->path ?? $file->name));
            if (! $this->option('apply')) {
                continue;
            }

            $ok = $file->path !== null && config("filesystems.disks.{$file->disk}.driver") === 'gdrive'
                ? Storage::disk($file->disk)->delete($file->path)
                : $drive->delete($file);
            $failed += $ok ? 0 : 1;
        }

        $this->info($this->option('apply') ? "Tidak dirujuk: $found, gagal dihapus: $failed" : "Tidak dirujuk: $found. Tambahkan --apply untuk menghapus.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
