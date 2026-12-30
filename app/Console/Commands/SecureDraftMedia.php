<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\MediaFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureDraftMedia extends Command
{
    protected $signature = 'media:secure-drafts {--apply : Benar-benar pindahkan file (tanpa ini hanya daftar)}';

    protected $description = 'Pindahkan file project Draft lama ke disk privat. Database tidak diubah.';

    public function handle(): int
    {
        $files = [];
        foreach (Project::where('status', 'Draft')->get() as $project) {
            foreach ($project->mediaValues() as $value) {
                $key = MediaFiles::key($value);
                if (! $key) {
                    if (str_contains((string) $value, '/storage/')) {
                        $this->warn("Project #{$project->id}: URL tidak dikenali, periksa manual: {$value}");
                    }
                } elseif (Storage::disk('public')->exists($key)) {
                    if (MediaFiles::visibility($key) === false) {
                        $files[$key] = $value;
                    } else {
                        $this->line("Tetap publik (dipakai data publik): {$key}");
                    }
                }
            }
        }

        foreach (array_keys($files) as $key) {
            $this->line(($this->option('apply') ? 'Pindahkan: ' : 'Akan dipindahkan: ') . $key);
        }

        if (! $this->option('apply')) {
            $this->info(count($files) . ' file. Jalankan dengan --apply untuk memindahkan.');

            return self::SUCCESS;
        }

        $failed = MediaFiles::sync($files);
        $this->info((count($files) - count($failed)) . ' file dipindahkan, ' . count($failed) . ' gagal.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
