<?php

namespace App\Console\Commands;

use App\Models\DriveFile;
use App\Services\GoogleDrive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class MigrateToDrive extends Command
{
    protected $signature = 'drive:migrate {--apply : Unggah (tanpa opsi ini hanya daftar)}';

    protected $description = 'Salin file lokal lama ke Google Drive. File lokal tidak dihapus.';

    public function handle(GoogleDrive $drive): int
    {
        if (config('filesystems.disks.public.driver') !== 'gdrive') {
            $this->error('Set UPLOAD_DRIVER=drive lalu jalankan php artisan config:clear.');

            return self::FAILURE;
        }

        $failed = 0;
        $sources = [
            [storage_path('app/public'), 'public', ''],
            [storage_path('app/private'), 'local', ''],
        ];
        foreach ($sources as [$root, $disk, $prefix]) {
            foreach (File::isDirectory($root) ? File::allFiles($root) : [] as $file) {
                $path = $prefix.str_replace('\\', '/', $file->getRelativePathname());
                if (str_starts_with($file->getFilename(), '.') || DriveFile::at($disk, $path)) {
                    continue;
                }
                $this->line("$disk: $path");
                if (! $this->option('apply')) {
                    continue;
                }

                $stream = fopen($file->getPathname(), 'r');
                $ok = Storage::disk($disk)->writeStream($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $row = $ok ? DriveFile::at($disk, $path) : null;
                if ($row && $row->md5 !== md5_file($file->getPathname())) {
                    $drive->delete($row);
                    $row = null;
                }
                if (! $row) {
                    $failed++;
                    $this->error("Gagal: $path");
                }
            }
        }
        $this->info($this->option('apply') ? "Selesai, gagal: $failed" : 'Mode daftar. Tambahkan --apply.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
