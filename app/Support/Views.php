<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/** Penghitung view website & magazine, disimpan di tabel settings (tanpa migration). */
class Views
{
    public static function hit(string $type, int $id): void
    {
        $key = "views:$type:$id";

        Setting::query()->insertOrIgnore([
            'key' => $key, 'value' => '0', 'label' => 'Views', 'type' => 'counter',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        // Tambah langsung di database agar kunjungan bersamaan tidak saling menimpa
        Setting::where('key', $key)->update(['value' => DB::raw('CAST(CAST(value AS INTEGER) + 1 AS TEXT)')]);
    }

    /** Semua hitungan dalam satu query: ['views:website:1' => '3', ...] */
    public static function all(): array
    {
        return Setting::where('key', 'like', 'views:%')->pluck('value', 'key')->all();
    }
}
