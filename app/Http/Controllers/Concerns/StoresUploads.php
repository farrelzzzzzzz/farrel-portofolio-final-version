<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

trait StoresUploads
{
    /** Simpan dengan nama acak. Gagal simpan dianggap error. */
    protected function storeUpload(UploadedFile $file, string $directory, array &$stored, string $disk = 'public'): string
    {
        $path = $file->store($directory, $disk);

        if (! $path) {
            throw ValidationException::withMessages(['upload' => 'File gagal disimpan. File lama tidak diubah.']);
        }

        return $stored[] = $path;
    }

    /**
     * Jalankan penyimpanan. Jika gagal di tengah jalan, hapus file BARU saja.
     * File lama baru boleh dihapus pemanggil setelah method ini berhasil.
     */
    protected function withNewFiles(callable $work): mixed
    {
        $stored = [];

        try {
            return $work($stored);
        } catch (\Throwable $e) {
            if ($stored) {
                // Nama file baru selalu acak, jadi aman dihapus dari kedua disk
                Storage::disk('public')->delete($stored);
                Storage::disk('local')->delete($stored);
            }

            throw $e;
        }
    }
}
