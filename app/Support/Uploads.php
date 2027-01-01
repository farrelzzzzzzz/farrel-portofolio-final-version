<?php

namespace App\Support;

/** Satu sumber aturan file admin: dipakai validasi server dan tampilan form. */
class Uploads
{
    public const MAX_KB = 122880; // 120 MB (125.829.120 byte) per file

    private const IMAGE = ['jpg', 'jpeg', 'png', 'webp'];

    public const SPECS = [
        'thumbnail'         => ['ext' => self::IMAGE, 'kb' => self::MAX_KB],
        'model_file'        => ['ext' => ['glb', 'gltf', 'obj', 'stl', 'blend'], 'kb' => self::MAX_KB],
        'video_file'        => ['ext' => ['mp4', 'webm'], 'kb' => self::MAX_KB],
        'project_pdf'       => ['ext' => ['pdf'], 'kb' => self::MAX_KB],
        'certificate_image' => ['ext' => self::IMAGE, 'kb' => self::MAX_KB],
        'certificate_pdf'   => ['ext' => ['pdf'], 'kb' => self::MAX_KB],
        'magazine_pdf'      => ['ext' => ['pdf'], 'kb' => self::MAX_KB],
        'magazine_cover'    => ['ext' => self::IMAGE, 'kb' => self::MAX_KB],
    ];

    /** Bagian aturan validasi: ekstensi + ukuran. */
    public static function rule(string $spec): string
    {
        ['ext' => $ext, 'kb' => $kb] = self::SPECS[$spec];

        return 'extensions:'.implode(',', $ext).'|max:'.$kb;
    }

    /** Batas yang benar-benar berlaku: aturan aplikasi atau batas PHP, mana yang lebih kecil. */
    public static function maxBytes(string $spec): int
    {
        // Direct upload tidak melewati PHP, jadi batas PHP tidak berlaku
        $php = self::direct() ? 0 : self::iniBytes('upload_max_filesize');
        $app = self::SPECS[$spec]['kb'] * 1024;

        return $php > 0 ? min($app, $php) : $app;
    }

    public static function direct(): bool
    {
        return config('filesystems.disks.public.driver') === 'gdrive';
    }

    public static function iniBytes(string $key): int
    {
        $value = trim((string) ini_get($key));
        $unit = ['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($value, -1))] ?? 1;

        return (int) $value * $unit;
    }

    public static function human(int $bytes): string
    {
        return $bytes >= 1048576
            ? rtrim(rtrim(number_format($bytes / 1048576, 1, '.', ''), '0'), '.').' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    public static function messages(): array
    {
        return [
            'required'    => ':attribute wajib diisi.',
            'extensions'  => 'Format :attribute tidak didukung. Gunakan: :values.',
            'mimes'       => 'Isi file :attribute tidak sesuai format: :values.',
            'image'       => ':attribute harus berupa gambar.',
            'max.file'    => 'Ukuran :attribute melebihi batas :max KB.',
            'max.string'  => ':attribute terlalu panjang (maksimal :max karakter).',
            'url'         => ':attribute harus berupa URL http atau https yang valid.',
            'uploaded'    => ':attribute gagal diunggah. Kemungkinan melebihi batas upload server.',
        ];
    }

    public static function attributes(): array
    {
        return [
            'title' => 'Judul', 'thumbnail' => 'Thumbnail', 'model_file' => 'File model 3D',
            'video_file' => 'File video', 'pdf_file' => 'File PDF', 'figma_url' => 'URL Figma',
            'canva_url' => 'URL Canva', 'pdf' => 'File PDF', 'cover_image' => 'Cover',
            'issuer' => 'Penerbit', 'image' => 'Gambar', 'credential_url' => 'URL kredensial',
            'url' => 'URL website', 'description' => 'Deskripsi',
        ];
    }
}
