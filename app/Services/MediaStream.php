<?php

namespace App\Services;

use App\Models\DriveFile;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Preview, streaming (Range) dan unduhan (?download=1) untuk file Drive maupun lokal. */
class MediaStream
{
    public static function respond(Request $request, string $disk, string $path, array $headers = [])
    {
        if (config("filesystems.disks.$disk.driver") === 'gdrive' && ($row = DriveFile::at($disk, $path))) {
            return self::drive($request, $row, $headers);
        }

        $root = config("filesystems.disks.$disk.legacy_root");
        $file = $root ? $root.'/'.$path : Storage::disk($disk)->path($path);
        if (! is_file($file) && $disk === 'public' && str_starts_with($path, 'uploads/umkm/')) {
            $file = public_path($path);
        }
        abort_unless(is_file($file), 404);

        $response = response()->file($file, $headers + ['X-Content-Type-Options' => 'nosniff']);

        return $request->boolean('download') ? $response->setContentDisposition('attachment') : $response;
    }

    /** URL bertanda tangan, berumur 1 jam, ke api/stream.js. Izin sudah diperiksa pemanggil. */
    private static function redirect(Request $request, DriveFile $file, array $headers)
    {
        $query = [
            'id' => $file->drive_id,
            'exp' => time() + 3600,
            'dl' => $request->boolean('download') ? '1' : '0',
            'name' => $file->name,
            'type' => $file->mime_type,
        ];
        $query['sig'] = hash_hmac('sha256', implode("\n", $query), (string) config('app.key'));

        return redirect('/api/stream?'.http_build_query($query), 302,
            ['Cache-Control' => 'private, no-store'] + $headers);
    }

    public static function drive(Request $request, DriveFile $file, array $headers = [])
    {
        if (config('integrations.stream_redirect') && $file->size > 4 * 1048576) {
            return self::redirect($request, $file, $headers);
        }

        $range = $request->header('Range');
        $range = $range && preg_match('/^bytes=(\d+-\d*|-\d+)$/', $range) ? $range : null;

        try {
            $source = app(GoogleDrive::class)->download($file, $range);
        } catch (RequestException $e) {
            report($e);
            abort($e->response->status() === 416 ? 416 : 502, 'File tidak dapat diambil dari Google Drive.');
        } catch (\Throwable $e) {
            report($e);
            abort(502, 'File tidak dapat diambil dari Google Drive.');
        }

        $name = str_replace(['"', '/', '\\', '%', "\r", "\n"], '-', $file->name);
        $ascii = preg_replace('/[^\x20-\x7E]/', '-', $name);
        $headers += [
            'Content-Type' => $file->mime_type,
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$ascii.'"',
        ];
        foreach (['Content-Length', 'Content-Range'] as $key) {
            if ($value = $source->getHeaderLine($key)) {
                $headers[$key] = $value;
            }
        }
        $body = $source->getBody();

        return response()->stream(function () use ($body) {
            @set_time_limit(0);
            while (! $body->eof() && ! connection_aborted()) {
                echo $body->read(262144);
                flush();
            }
        }, $source->getStatusCode(), $headers);
    }
}
