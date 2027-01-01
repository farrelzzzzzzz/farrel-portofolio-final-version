<?php

namespace App\Http\Controllers;

use App\Services\GoogleDrive;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;

/** Membuat sesi resumable Drive. Browser hanya menerima URL sesi, bukan access token. */
class DirectUploadController extends Controller
{
    /** field form => [spec, folder Drive] */
    public const FIELDS = [
        'thumbnail' => ['thumbnail', 'project_images'],
        'model_file' => ['model_file', 'models3d'],
        'video_file' => ['video_file', 'videos'],
        'media_image' => ['thumbnail', 'project_images'],
        'media_video' => ['video_file', 'videos'],
        'pdf_file' => ['project_pdf', null],
        'image' => ['certificate_image', 'certificates'],
        'pdf' => ['magazine_pdf', 'magazines'],
        'cover_image' => ['magazine_cover', 'magazines'],
    ];

    public function __invoke(Request $request, GoogleDrive $drive)
    {
        abort_unless(Uploads::direct(), 404);

        $data = $request->validate([
            'field' => 'required|string|in:'.implode(',', array_keys(self::FIELDS)),
            'name' => 'required|string|max:200',
            'size' => 'required|integer|min:1|max:'.(Uploads::MAX_KB * 1024),
            'context' => 'nullable|string|max:500',
        ], ['size.max' => 'Ukuran file melebihi batas 120 MB.']);

        [$spec, $folder] = self::FIELDS[$data['field']];
        $name = basename(str_replace('\\', '/', $data['name']));
        abort_unless(in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), Uploads::SPECS[$spec]['ext'], true), 422, 'Format file tidak didukung.');

        $context = $data['context'] ?? '';
        if ($data['field'] === 'pdf_file' && str_contains($context, 'certificates')) {
            $folder = 'certificates';
        }
        if (str_contains($context, 'showcase') || str_contains($context, 'website')) {
            $folder = null;
        }

        $mime = (new ExtensionMimeTypeDetector)->detectMimeTypeFromPath($name) ?? 'application/octet-stream';
        $session = $drive->session($name, $mime, (int) $data['size'], config('integrations.drive.folders.'.$folder), $request->getSchemeAndHttpHost());

        return response()->json([
            'url' => $session['url'],
            'mime' => $mime,
            'token' => Crypt::encrypt([
                'id' => $session['id'], 'field' => $data['field'], 'name' => $name,
                'size' => (int) $data['size'], 'user' => $request->user()->getAuthIdentifier(), 'exp' => time() + 7200,
            ]),
        ]);
    }
}
