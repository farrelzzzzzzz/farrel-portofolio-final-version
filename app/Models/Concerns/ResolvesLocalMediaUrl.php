<?php

namespace App\Models\Concerns;

trait ResolvesLocalMediaUrl
{
    /**
     * Data lama menyimpan URL "http://127.0.0.1:8000/storage/...".
     * Saat dibaca, ganti dengan host aplikasi sekarang. Nilai di database tidak diubah.
     */
    protected function resolveMediaUrl(?string $value): ?string
    {
        if ($value && preg_match('#^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/storage/(.+)$#i', $value, $m)) {
            return asset('storage/' . $m[1]);
        }

        return $value;
    }

    /** Cegah skema berbahaya (javascript:, data:) dari data lama. */
    protected function webUrlOrNull(?string $value): ?string
    {
        return $value && preg_match('#^https?://#i', $value) ? $value : null;
    }
}
