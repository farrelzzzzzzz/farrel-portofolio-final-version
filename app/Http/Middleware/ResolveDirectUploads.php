<?php

namespace App\Http\Middleware;

use App\Models\DriveFile;
use App\Services\GoogleDrive;
use App\Support\DirectUpload;
use App\Support\Uploads;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/** Ubah token "direct[field]" menjadi file terverifikasi, sehingga validasi controller tetap berlaku. */
class ResolveDirectUploads
{
    public function handle(Request $request, Closure $next)
    {
        $tokens = $request->input('direct');
        if (! is_array($tokens) || $request->isMethodSafe() || ! $request->user() || ! Uploads::direct()) {
            return $next($request);
        }

        $temp = $uploaded = [];
        try {
            foreach ($tokens as $field => $token) {
                try {
                    $claim = Crypt::decrypt((string) $token);
                    if ($claim['field'] !== $field || $claim['user'] !== $request->user()->getAuthIdentifier()
                        || $claim['exp'] < time() || DriveFile::where('drive_id', $claim['id'])->exists()) {
                        throw new \RuntimeException('Token upload tidak berlaku.');
                    }
                    [$attributes, $head] = app(GoogleDrive::class)->inspect($claim['id']);
                    if ($attributes['size'] !== $claim['size'] || $attributes['size'] > Uploads::MAX_KB * 1024) {
                        app(GoogleDrive::class)->discard($claim['id']);
                        throw new \RuntimeException('Ukuran file di Drive tidak sesuai.');
                    }
                } catch (\Throwable $e) {
                    report($e);
                    throw ValidationException::withMessages([$field => 'Upload tidak dapat diverifikasi. Pilih file lagi.']);
                }

                $temp[] = $path = tempnam(sys_get_temp_dir(), 'du');
                file_put_contents($path, $head);
                $uploaded[$field] = $claim['id'];
                $request->files->set($field, new DirectUpload($path, ['name' => $claim['name']] + $attributes));
            }

            $response = $next($request);
            $this->discardRejected($uploaded, $response->exception ?? null);

            return $response;
        } finally {
            array_map(fn ($path) => @unlink($path), $temp);
        }
    }

    /**
     * File ditolak validasi: hapus dari Drive. Browser hanya membuang token field yang error,
     * jadi file field lain dipertahankan untuk "Coba lagi". File yang sudah tercatat tidak disentuh.
     */
    private function discardRejected(array $uploaded, ?\Throwable $error): void
    {
        if (! $error instanceof ValidationException) {
            return;
        }

        foreach (array_intersect_key($uploaded, $error->errors()) as $id) {
            try {
                if (! DriveFile::where('drive_id', $id)->exists()) {
                    app(GoogleDrive::class)->discard($id);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
