<?php

namespace App\Services;

use App\Models\DriveFile;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class GoogleDrive
{
    private const API = 'https://www.googleapis.com/drive/v3/files';

    public function client(): PendingRequest
    {
        $token = Cache::get('drive_token');
        if (! $token) {
            $c = config('integrations.drive');
            foreach (['client_id', 'client_secret', 'refresh_token'] as $required) {
                if (empty($c[$required])) {
                    throw new RuntimeException('Konfigurasi Google Drive belum lengkap: GOOGLE_DRIVE_'.strtoupper($required).' belum diisi.');
                }
            }
            $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'client_id' => $c['client_id'],
                'client_secret' => $c['client_secret'],
                'refresh_token' => $c['refresh_token'],
                'grant_type' => 'refresh_token',
            ])->throw()->json('access_token');
            Cache::put('drive_token', $token, 3000);
        }

        return Http::withToken($token)->timeout(300);
    }

    /**
     * Ulangi operasi yang aman diulang: token kedaluwarsa (401), 429, 5xx, atau koneksi putus.
     * Tidak dipakai untuk unggah/salin isi file, agar tidak membuat duplikat di Drive.
     */
    private function retry(callable $request): Response
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                $response = $request($this->client());
            } catch (ConnectionException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
                Sleep::for($attempt * 500)->milliseconds();

                continue;
            }
            $status = $response->status();
            if ($attempt >= 3 || ($status !== 401 && $status !== 429 && $status < 500)) {
                return $response;
            }
            if ($status === 401) {
                Cache::forget('drive_token');
            } else {
                Sleep::for($attempt * 500)->milliseconds();
            }
        }
    }

    /** Catat metadata. Jika database gagal, file yang baru diunggah dibuang agar tidak menjadi orphan. */
    public function record(array $attributes): DriveFile
    {
        try {
            return DriveFile::create($attributes);
        } catch (\Throwable $e) {
            try {
                $this->retry(fn ($http) => $http->delete(self::API.'/'.$attributes['drive_id']))->throw();
            } catch (\Throwable $cleanup) {
                report($cleanup);
                logger()->error('Drive: file tanpa metadata', ['drive_id' => $attributes['drive_id']]);
            }

            throw $e;
        }
    }

    public function upload(UploadedFile $file): DriveFile
    {
        if ($file instanceof \App\Support\DirectUpload) {
            return $this->record($file->attributes + ['mime_type' => $file->getMimeType()]);
        }
        $stream = fopen($file->getRealPath(), 'r');

        return $this->record($this->put($stream, $file->getClientOriginalName(), $file->getMimeType() ?: 'application/octet-stream'));
    }

    /** Upload resumable secara stream. Mengembalikan atribut DriveFile. */
    public function put($stream, string $name, string $mime, ?string $folderId = null): array
    {
        @set_time_limit(0);
        $folder = $folderId ?: config('integrations.drive.folder_id');
        $session = $this->retry(fn ($http) => $http->withHeaders(['X-Upload-Content-Type' => $mime])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,webViewLink,size,md5Checksum', array_filter([
                'name' => $name,
                'parents' => $folder ? [$folder] : null,
            ])))->throw()->header('Location');

        if (! $session) {
            throw new RuntimeException('Sesi upload Drive tidak tersedia.');
        }

        $body = Utils::streamFor($stream);
        $data = $this->client()->withBody($body, $mime)->put($session)->throw()->json();
        $body->detach(); // resource ditutup oleh pemanggil

        return [
            'drive_id' => $data['id'],
            'name' => $name,
            'mime_type' => $mime,
            'size' => (int) ($data['size'] ?? 0),
            'md5' => $data['md5Checksum'] ?? null,
            'url' => $data['webViewLink'] ?? null,
        ];
    }

    /**
     * Ganti isi file pada ID Google Drive yang sama (bukan membuat file baru).
     * Metadata/path lokal tetap terikat pada Drive ID lama.
     */
    public function replace(DriveFile $file, $stream, string $mime): array
    {
        @set_time_limit(0);
        $body = Utils::streamFor($stream);
        try {
            $data = $this->retry(function ($http) use ($body, $mime, $file) {
                if ($body->isSeekable()) {
                    $body->rewind();
                }

                return $http->withBody($body, $mime)
                    ->patch('https://www.googleapis.com/upload/drive/v3/files/'.$file->drive_id.'?uploadType=media&fields=id,size,md5Checksum,webViewLink');
            })->throw()->json();
        } finally {
            $body->detach();
        }

        return [
            'name' => $file->name,
            'mime_type' => $mime,
            'size' => (int) ($data['size'] ?? 0),
            'md5' => $data['md5Checksum'] ?? null,
            'url' => $data['webViewLink'] ?? $file->url,
        ];
    }

    public function download(DriveFile $file, ?string $range = null): ResponseInterface
    {
        return $this->retry(fn ($http) => $http->withHeaders($range ? ['Range' => $range] : [])->withOptions(['stream' => true])
            ->get(self::API.'/'.$file->drive_id.'?alt=media'))->throw()->toPsrResponse();
    }

    /** Sesi resumable untuk browser. ID dibuat dulu agar tidak bisa ditukar oleh klien. */
    public function session(string $name, string $mime, int $size, ?string $folder, string $origin): array
    {
        $id = $this->retry(fn ($http) => $http->get(self::API.'/generateIds?count=1'))->throw()->json('ids.0');
        $folder = $folder ?: config('integrations.drive.folder_id');
        $url = $this->retry(fn ($http) => $http->withHeaders([
            'Origin' => $origin, 'X-Upload-Content-Type' => $mime, 'X-Upload-Content-Length' => (string) $size,
        ])->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable', array_filter([
            'id' => $id, 'name' => $name, 'parents' => $folder ? [$folder] : null,
        ])))->throw()->header('Location');

        if (! $id || ! $url) {
            throw new RuntimeException('Sesi upload Drive tidak tersedia.');
        }

        return ['id' => $id, 'url' => $url];
    }

    /** Metadata asli dari Drive + 64 KB pertama isi file. */
    public function inspect(string $id): array
    {
        $data = $this->retry(fn ($http) => $http->get(self::API.'/'.$id.'?fields=id,size,md5Checksum,webViewLink,trashed'))->throw()->json();
        if (! empty($data['trashed']) || empty($data['size'])) {
            throw new RuntimeException('File Drive kosong atau sudah dihapus.');
        }
        $head = $this->retry(fn ($http) => $http->withHeaders(['Range' => 'bytes=0-65535'])
            ->get(self::API.'/'.$id.'?alt=media'))->throw()->body();

        return [[
            'drive_id' => $id, 'size' => (int) $data['size'],
            'md5' => $data['md5Checksum'] ?? null, 'url' => $data['webViewLink'] ?? null,
        ], substr($head, 0, 65536)];
    }

    public function discard(string $id): void
    {
        $response = $this->retry(fn ($http) => $http->delete(self::API.'/'.$id));
        if ($response->failed() && $response->status() !== 404) {
            logger()->warning('Drive: file ditolak belum terhapus', ['drive_id' => $id]);
        }
    }

    public function copy(DriveFile $file): string
    {
        return $this->client()->post(self::API.'/'.$file->drive_id.'/copy', ['name' => $file->name])->throw()->json('id');
    }

    /** Kegagalan hapus hanya dicatat; baris DB dipertahankan agar bisa dibersihkan. */
    public function delete(?DriveFile $file): bool
    {
        if (! $file) {
            return true;
        }
        try {
            $response = $this->retry(fn ($http) => $http->delete(self::API.'/'.$file->drive_id));
            if ($response->status() !== 404) {
                $response->throw();
            }
            $file->delete();

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
