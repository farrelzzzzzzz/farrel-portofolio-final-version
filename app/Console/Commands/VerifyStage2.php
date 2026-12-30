<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\DriveFile;
use App\Models\Project;
use App\Models\WebShowcase;
use App\Services\GoogleDrive;
use App\Services\MediaFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Verifikasi integrasi ASLI (Supabase PostgreSQL + Google Drive). Tidak menjalankan migration.
 * Tanpa opsi: hanya membaca. --crud menulis data uji. --with-delete menghapus HANYA file yang dibuat run itu.
 * Keluaran tidak memuat secret.
 */
class VerifyStage2 extends Command
{
    protected $signature = 'stage2:verify {--crud : Uji tulis (project & folder UJI saja)} {--with-delete : Ikut menguji hapus pada file buatan run ini}';

    protected $description = 'Verifikasi Supabase PostgreSQL dan Google Drive asli.';

    private const DRIVE = 'https://www.googleapis.com/drive/v3/files';

    private int $failed = 0;

    private ?string $folderName = null;

    public function handle(GoogleDrive $drive): int
    {
        $this->line('stage2:verify | APP_ENV='.app()->environment().' | '.now()->toDateTimeString());
        if (app()->configurationIsCached()) {
            $this->error('Config ter-cache, .env.uji diabaikan. Jalankan: php artisan config:clear');

            return self::FAILURE;
        }

        $this->configuration();
        $migrated = $this->database();
        $this->supabaseApi($migrated);
        $driveOk = $this->drive($drive);
        if ($migrated && $driveOk) {
            $this->consistency($drive);
        }

        if ($this->option('crud')) {
            if ($this->failed || ! $migrated || ! $driveOk) {
                $this->error('CRUD tidak dijalankan: selesaikan dulu FAIL / migration di atas.');
                $this->failed++;
            } else {
                $this->crud($drive);
            }
        } else {
            $this->line('CRUD: DILEWATI (tambahkan --crud)');
        }

        $this->line($this->failed ? "HASIL: {$this->failed} FAIL" : 'HASIL: semua yang dijalankan PASS');

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    /** Jalankan satu pemeriksaan. Gagal = melempar exception atau mengembalikan false. */
    private function check(string $label, callable $test): bool
    {
        try {
            $result = $test();
            $ok = $result !== false;
        } catch (\Throwable $e) {
            $ok = false;
            $result = $this->redact($e->getMessage());
        }
        $this->failed += $ok ? 0 : 1;
        $this->line(($ok ? '  PASS ' : '  FAIL ').$label.(is_string($result) ? ": $result" : ''));

        return $ok;
    }

    private function redact(string $message): string
    {
        $secrets = [
            config('database.connections.pgsql.password'), config('database.connections.pgsql.username'),
            config('database.connections.pgsql.host'), config('integrations.supabase.anon_key'),
            config('integrations.supabase.url'), ...array_values(config('integrations.drive')),
        ];
        foreach (array_filter($secrets, fn ($s) => strlen((string) $s) >= 4) as $secret) {
            $message = str_replace($secret, '***', $message);
        }

        return Str::limit(Str::squish($message), 200);
    }

    private function must(bool $condition, string $why): void
    {
        if (! $condition) {
            throw new RuntimeException($why);
        }
    }

    private function configuration(): void
    {
        $this->line('1. Konfigurasi (hanya terisi/kosong)');
        $db = config('database.connections.pgsql');
        $values = [
            'APP_KEY' => config('app.key'), 'DB_HOST' => $db['host'], 'DB_USERNAME' => $db['username'], 'DB_PASSWORD' => $db['password'],
            'SUPABASE_URL' => config('integrations.supabase.url'), 'SUPABASE_ANON_KEY' => config('integrations.supabase.anon_key'),
            'SUPABASE_ADMIN_EMAILS' => config('integrations.supabase.admins'),
            'GOOGLE_DRIVE_CLIENT_ID' => config('integrations.drive.client_id'),
            'GOOGLE_DRIVE_CLIENT_SECRET' => config('integrations.drive.client_secret'),
            'GOOGLE_DRIVE_REFRESH_TOKEN' => config('integrations.drive.refresh_token'),
            'GOOGLE_DRIVE_FOLDER_ID' => config('integrations.drive.folder_id'),
        ];
        foreach ($values as $name => $value) {
            $this->check($name, fn () => ! empty($value) ? 'terisi' : false);
        }
        $this->check('DB_CONNECTION=pgsql', fn () => config('database.default') === 'pgsql');
        $this->check('DB_SSLMODE=require', fn () => in_array($db['sslmode'], ['require', 'verify-ca', 'verify-full'], true));
        $this->check('UPLOAD_DRIVER=drive', fn () => config('filesystems.disks.public.driver') === 'gdrive');
        $this->check('DB dan SUPABASE_URL satu project', function () use ($db) {
            $ref = Str::before((string) parse_url((string) config('integrations.supabase.url'), PHP_URL_HOST), '.');

            return $ref !== '' && str_contains($db['host'].' '.$db['username'], $ref);
        });
    }

    private function database(): bool
    {
        $this->line('2. Database');
        if (! $this->check('Koneksi PostgreSQL', function () {
            $this->must(DB::getDriverName() === 'pgsql', 'koneksi aktif bukan pgsql');

            return Str::before(DB::selectOne('select version() v')->v, ' on ');
        })) {
            return false;
        }

        $migrator = app('migrator');
        $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
        $pending = array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $ran);
        if ($pending) {
            $this->line('  PENDING '.count($pending).' migration (belum dijalankan):');
            foreach ($pending as $name) {
                $this->line("    - $name");
            }

            return false;
        }
        $this->line('  PASS tidak ada migration pending');

        $this->check('RLS aktif di semua tabel public', function () {
            $tables = DB::select("select c.relname n, c.relrowsecurity r from pg_class c join pg_namespace s on s.oid=c.relnamespace where s.nspname='public' and c.relkind in ('r','p')");
            $off = array_column(array_filter($tables, fn ($t) => ! $t->r), 'n');
            $this->must(! $off, 'RLS mati: '.implode(', ', $off));

            return count($tables).' tabel';
        });
        $this->check('Tidak ada policy publik', function () {
            $rows = DB::select("select tablename t, policyname p from pg_policies where schemaname='public'");
            $this->must(! $rows, 'ada policy, tinjau: '.implode(', ', array_map(fn ($r) => "$r->t.$r->p", $rows)));
        });
        $this->check('Relasi (foreign key)', function () {
            $found = array_column(DB::select("select conrelid::regclass::text || '>' || confrelid::regclass::text k from pg_constraint where contype='f' and connamespace='public'::regnamespace"), 'k');
            $missing = array_diff(['web_showcases>drive_files', 'umkm_products>umkm_categories', 'umkm_order_items>umkm_orders', 'umkm_order_items>umkm_products'], $found);
            $this->must(! $missing, 'hilang: '.implode(', ', $missing));

            return implode(', ', $found);
        });

        return true;
    }

    private function supabaseApi(bool $migrated): void
    {
        $this->line('3. Supabase API');
        $url = rtrim((string) config('integrations.supabase.url'), '/');
        $headers = ['apikey' => (string) config('integrations.supabase.anon_key')];
        $keyOk = $this->check('Auth menerima anon key', fn () => Http::timeout(15)->withHeaders($headers)->get("$url/auth/v1/settings")->status() === 200);
        if (! $keyOk || ! $migrated) {
            $this->line('  SKIP uji baca anonim (butuh key valid dan tabel sudah ada)');

            return;
        }
        // Tabel migrations pasti berisi baris, jadi hasil kosong berarti benar-benar tertutup
        $this->check('Anon key tidak bisa membaca data', function () use ($url, $headers) {
            $r = Http::timeout(15)->withHeaders($headers)->get("$url/rest/v1/migrations?select=id&limit=1");
            $this->must(in_array($r->status(), [200, 401, 403, 404], true), 'HTTP '.$r->status().', hasil tidak meyakinkan');
            $this->must(! ($r->status() === 200 && $r->json()), 'baris terbaca lewat Data API: jalankan supabase/enable_rls.sql');

            return 'HTTP '.$r->status();
        });
    }

    private function meta(GoogleDrive $drive, string $id): ?array
    {
        $r = $drive->client()->get(self::DRIVE."/$id", ['fields' => 'id,name,mimeType,size,md5Checksum,trashed,parents,capabilities(canAddChildren)']);

        return $r->status() === 404 ? null : $r->throw()->json();
    }

    private function drive(GoogleDrive $drive): bool
    {
        $this->line('4. Google Drive');
        Cache::store('array')->flush();
        config(['cache.default' => 'array']); // jangan memakai token tersimpan milik lingkungan lain

        return $this->check('Token dan folder dapat ditulis', function () use ($drive) {
            $folder = $this->meta($drive, (string) config('integrations.drive.folder_id'));
            $this->must($folder && ! ($folder['trashed'] ?? false), 'folder tidak ditemukan');
            $this->must($folder['mimeType'] === 'application/vnd.google-apps.folder', 'ID bukan folder');
            $this->must($folder['capabilities']['canAddChildren'] ?? false, 'tidak punya izin tulis');
            $this->folderName = $folder['name'];

            return "folder \"{$folder['name']}\"";
        });
    }

    private function consistency(GoogleDrive $drive): void
    {
        $this->line('5. Konsistensi metadata (baca saja)');
        $this->check('Setiap baris drive_files cocok dengan Drive', function () use ($drive) {
            $folder = config('integrations.drive.folder_id');
            $bad = [];
            $total = 0;
            foreach (DriveFile::lazyById() as $row) {
                $total++;
                $m = $this->meta($drive, $row->drive_id);
                $problem = match (true) {
                    ! $m => 'tidak ada di Drive',
                    $m['trashed'] ?? false => 'di Sampah',
                    (int) ($m['size'] ?? 0) !== (int) $row->size => 'ukuran beda',
                    $row->md5 && ($m['md5Checksum'] ?? null) !== $row->md5 => 'md5 beda',
                    ! in_array($folder, $m['parents'] ?? [], true) => 'di luar folder',
                    default => null,
                };
                if ($problem) {
                    $bad[] = "#{$row->id} $problem";
                }
            }
            $this->must(! $bad, count($bad)." dari $total bermasalah: ".implode('; ', array_slice($bad, 0, 10)));

            return "$total baris";
        });
        $this->check('File di folder tanpa metadata', function () use ($drive) {
            $known = DriveFile::pluck('drive_id')->flip();
            $folder = config('integrations.drive.folder_id');
            $orphans = 0;
            $page = null;
            do {
                $data = $drive->client()->get(self::DRIVE, array_filter([
                    'q' => "'$folder' in parents and trashed=false", 'fields' => 'nextPageToken,files(id)', 'pageSize' => 1000, 'pageToken' => $page,
                ]))->throw()->json();
                foreach ($data['files'] ?? [] as $file) {
                    $orphans += $known->has($file['id']) ? 0 : 1;
                }
                $page = $data['nextPageToken'] ?? null;
            } while ($page);

            // Informasi saja: tidak ada yang dihapus
            return "$orphans file";
        });
    }

    private function crud(GoogleDrive $drive): void
    {
        $this->line('6. CRUD nyata');
        $safe = $this->check('Pengaman lingkungan uji', function () {
            $this->must(! app()->environment('production'), 'APP_ENV=production');
            $this->must((bool) preg_match('/uji|test/i', (string) $this->folderName), 'nama folder Drive harus memuat "uji" atau "test"');
        });
        if (! $safe) {
            return;
        }
        if (! $this->confirm("Tulis data uji ke folder \"{$this->folderName}\" dan database ini?")) {
            $this->line('  DIBATALKAN');
            $this->failed++;

            return;
        }

        $run = 'stage2-'.Str::lower(Str::random(12));
        $path = "certificates/$run.png";
        $disk = Storage::disk('public');
        $one = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $two = $one."\n$run";
        $matches = function (DriveFile $row, string $content) use ($drive) {
            $m = $this->meta($drive, $row->drive_id);
            $this->must($m !== null && ! ($m['trashed'] ?? false), 'file tidak ada di Drive');
            $this->must($m['md5Checksum'] === md5($content) && $row->md5 === md5($content), 'md5 Drive/database tidak cocok');
            $this->must((int) $m['size'] === strlen($content) && (int) $row->size === strlen($content), 'ukuran tidak cocok');
        };

        $thumb = "thumbnails/$run.png";
        $unused = $this->check('Identitas uji belum terpakai', fn () => ! DriveFile::where('path', 'like', "%$run%")->orWhere('name', 'like', "$run%")->exists()
            && ! Project::where('slug', "$run-p")->exists()
            && ! Certificate::whereIn('title', ["$run-a", "$run-b"])->exists()
            && ! WebShowcase::where('title', "$run-w")->exists());
        if (! $unused) {
            return; // jangan sentuh apa pun yang bukan buatan run ini
        }

        try {
            $this->scenario($drive, $run, $path, $thumb, $one, $two, $matches);
        } catch (\Throwable $e) {
            $this->check('CRUD terhenti', fn () => throw $e);
        } finally {
            if ($this->option('with-delete')) {
                $this->check("Cleanup artefak $run", fn () => $this->cleanup($drive, $run, [$path, $thumb]));
            } else {
                $this->line("  SKIP Delete (tanpa --with-delete). File & baris uji \"$run*\" dibiarkan.");
            }
        }
    }

    private function scenario(GoogleDrive $drive, string $run, string $path, string $thumb, string $one, string $two, callable $matches): void
    {
        $disk = Storage::disk('public');
        $created = $this->check('Create: unggah + metadata', function () use ($disk, $path, $one, $matches) {
            $this->must($disk->put($path, $one), 'unggah gagal (lihat log)');
            $matches(DriveFile::at('public', $path), $one);
        });
        if (! $created) {
            return;
        }
        $row = DriveFile::at('public', $path);
        $this->check('Read: isi sama dan Range', function () use ($disk, $path, $one, $drive, $row) {
            $this->must($disk->get($path) === $one, 'isi unduhan berbeda');
            $this->must($drive->download($row, 'bytes=0-3')->getStatusCode() === 206, 'Range tidak didukung');
        });
        $this->check('Update: ID Drive tetap, metadata ikut', function () use ($disk, $path, $two, $row, $matches) {
            $this->must($disk->put($path, $two), 'ganti isi gagal');
            $fresh = DriveFile::at('public', $path);
            $this->must($fresh->drive_id === $row->drive_id, 'ID berubah');
            $matches($fresh, $two);
        });

        $first = Certificate::create(['title' => "$run-a", 'issuer' => 'uji', 'image' => $path]);
        $second = Certificate::create(['title' => "$run-b", 'issuer' => 'uji', 'image' => $path]);
        $this->check('Hapus satu rujukan: file yang masih dipakai aman', function () use ($first, $path, $two, $matches) {
            $first->delete();
            $this->must(MediaFiles::sync([$path]) === [], 'sync gagal');
            $matches(DriveFile::at('public', $path), $two);
        });

        $project = null;
        $this->check('Draft lalu publish: file berpindah tanpa hilang', function () use ($run, $thumb, $one, $disk, $matches, &$project) {
            $this->must($disk->put($thumb, $one), 'unggah gagal');
            $project = Project::create(['title' => "$run-p", 'slug' => "$run-p", 'category' => 'uji', 'status' => 'Draft', 'thumbnail' => $thumb]);
            $this->must(MediaFiles::sync([$thumb]) === [], 'pindah ke privat gagal');
            $matches(DriveFile::at('local', $thumb) ?? throw new RuntimeException('metadata privat hilang'), $one);
            MediaFiles::stageForPublic([$thumb]);
            $project->update(['status' => 'Published']);
            $this->must(MediaFiles::sync([$thumb]) === [], 'publish gagal');
            $matches(DriveFile::at('public', $thumb) ?? throw new RuntimeException('metadata publik hilang'), $one);
            $this->must(DriveFile::at('local', $thumb) === null, 'salinan privat tersisa');
        });

        $site = null;
        $this->check('Relasi web_showcases -> drive_files', function () use ($drive, $run, $one, &$site) {
            $stream = fopen('php://temp', 'w+');
            fwrite($stream, $one);
            rewind($stream);
            $file = $drive->record($drive->put($stream, "$run-showcase.png", 'image/png'));
            fclose($stream);
            $site = WebShowcase::create(['title' => "$run-w", 'description' => '', 'url' => 'https://example.com', 'thumbnail_id' => $file->id]);
            $this->must($site->fresh()->thumbnail?->drive_id === $file->drive_id, 'relasi tidak terbaca');
        });
    }

    /**
     * Hapus HANYA artefak run ini (judul/path/nama berisi identitas uniknya), juga bila run gagal di tengah.
     * File yang ternyata dirujuk data lain dipertahankan dan dilaporkan.
     */
    private function cleanup(GoogleDrive $drive, string $run, array $paths): string
    {
        $problems = [];
        $attempt = function (string $what, callable $action) use (&$problems) {
            try {
                if ($action() === false) {
                    $problems[] = $what;
                }
            } catch (\Throwable $e) {
                $problems[] = "$what (".class_basename($e).')';
            }
        };

        // Baris data lebih dulu (judul persis), agar file uji tidak lagi dirujuk
        $attempt('baris website', fn () => WebShowcase::where('title', "$run-w")->delete());
        $attempt('baris project', fn () => Project::where('slug', "$run-p")->where('title', "$run-p")->delete());
        $attempt('baris sertifikat', fn () => Certificate::whereIn('title', ["$run-a", "$run-b"])->delete());

        $showcase = "$run-showcase.png";
        $attempt('file uji', function () use ($drive, $paths, $showcase, &$problems) {
            $rows = DriveFile::whereIn('path', $paths)->orWhere('name', $showcase)->get();
            foreach ($rows as $row) {
                $shared = ($row->path && MediaFiles::visibility($row->path) !== null)
                    || WebShowcase::where('thumbnail_id', $row->id)->exists()
                    || DriveFile::where('drive_id', $row->drive_id)->whereNotIn('id', $rows->modelKeys())->exists();
                if ($shared) {
                    $problems[] = "file #{$row->id} dipakai data lain, dipertahankan";
                } elseif (! $drive->delete($row)) {
                    $problems[] = "file #{$row->id} gagal dihapus";
                }
            }
        });

        // Sisa di Drive tanpa metadata (mis. koneksi putus setelah unggah), dicari dengan nama persis
        $names = [...array_map('basename', $paths), $showcase];
        $attempt('sisa file di Drive', function () use ($drive, $names) {
            $folder = config('integrations.drive.folder_id');
            foreach (array_unique($names) as $name) {
                $files = $drive->client()->get(self::DRIVE, [
                    'q' => "name='$name' and '$folder' in parents and trashed=false", 'fields' => 'files(id,name)',
                ])->throw()->json('files', []);
                foreach ($files as $file) {
                    if ($file['name'] === $name && ! DriveFile::where('drive_id', $file['id'])->exists()) {
                        $drive->client()->delete(self::DRIVE."/{$file['id']}")->throw();
                    }
                }
            }
        });

        $this->must(! $problems, 'belum bersih: '.implode('; ', $problems));

        return 'bersih';
    }
}