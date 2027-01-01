<?php

namespace App\Http\Controllers;

use App\Models\DriveFile;
use App\Models\WebShowcase;
use App\Services\GoogleDrive;
use App\Services\MediaStream;
use App\Services\SafeHttp;
use App\Services\WebsitePreview;
use App\Support\Uploads;
use Illuminate\Http\Request;

class WebShowcaseController extends Controller
{
    public function index()
    {
        return view('showcase.index', ['sites' => WebShowcase::with('thumbnail')->where('is_published', true)->ordered()->get()]);
    }

    public function show(WebShowcase $showcase)
    {
        abort_unless($showcase->is_published || auth()->check(), 404);

        \App\Support\Views::hit('website', $showcase->id);

        return view('showcase.show', ['site' => $showcase->load('thumbnail')]);
    }

    public function admin(Request $request)
    {
        return view('showcase.admin', [
            'sites' => WebShowcase::with('thumbnail')->ordered()->get(),
            'edit' => $request->integer('edit') ? WebShowcase::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function save(Request $request, SafeHttp $http, WebsitePreview $preview, ?WebShowcase $showcase = null)
    {
        $showcase ??= new WebShowcase;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'url' => ['bail', 'required', 'string', 'max:2048', 'url:http,https', function ($a, $v, $fail) use ($request, $http, $showcase) {
                // URL lama sudah lolos pemeriksaan; jangan cek DNS lagi saat hanya mengedit data lain
                if ($showcase->exists && $showcase->url === $v) {
                    return;
                }
                // Host sendiri dilarang agar sandbox iframe tidak bisa ditembus
                if ($this->ownHost($v, $request)) {
                    return $fail('URL tidak boleh mengarah ke situs ini.');
                }
                try {
                    $http->target($v);
                } catch (\RuntimeException $e) {
                    $fail($e->getMessage());
                }
            }],
            'category' => ['nullable', 'string', 'max:60'],
            'technologies' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', Uploads::rule('thumbnail')],
        ], [
            // Kunci 'url' tanpa titik menimpa SEMUA pesan field url, termasuk alasan dari SafeHttp
            ...\Illuminate\Support\Arr::except(Uploads::messages(), 'url'),
            'url.url' => 'URL website harus berupa URL http atau https yang valid.',
        ], Uploads::attributes());
        $data['sort_order'] = (int) ($data['sort_order'] ?? $showcase->sort_order ?? 0);
        $data['is_published'] = $request->boolean('is_published');
        $urlChanged = ! $showcase->exists || $showcase->url !== $data['url'];
        $info = null;
        @set_time_limit(120);
        if ($urlChanged) {
            $info = $this->inspect($preview, $data['url'], $request);
            $data['meta_title'] = $info['title'];
            $data['embeddable'] = $info['embeddable'];
            if (! $showcase->exists) {
                $data['description'] ??= $info['description'];
            }
        }
        $data['description'] ??= '';
        $data['title'] ??= ($info ? $info['title'] : $showcase->meta_title) ?: parse_url($data['url'], PHP_URL_HOST);

        unset($data['thumbnail']);
        $drive = app(GoogleDrive::class);
        $old = $showcase->thumbnail;
        $new = null;
        if ($request->hasFile('thumbnail')) {
            try {
                $new = $drive->upload($request->file('thumbnail'));
            } catch (\Throwable $e) {
                report($e);
                throw \Illuminate\Validation\ValidationException::withMessages(['thumbnail' => 'Thumbnail gagal diunggah ke Google Drive. Periksa konfigurasi Drive.']);
            }
            $data['thumbnail_id'] = $new->id;
        }

        try {
            $showcase->fill($data)->save();
        } catch (\Throwable $e) {
            $drive->delete($new);
            throw $e;
        }

        // File lama dihapus hanya setelah data baru tersimpan
        if ($new && $old) {
            $drive->delete($old);
        }

        return redirect()->route('admin.assets', 'website')->with('success', 'Website disimpan.')
            ->with('warning', ($info['error'] ?? null) ?: null);
    }

    /** Periksa ulang izin embed saja. Ini bukan pemeriksaan online/offline. */
    public function refresh(Request $request, WebShowcase $showcase, WebsitePreview $preview)
    {
        $info = $this->inspect($preview, $showcase->url, $request);
        if ($info['embeddable'] === null) {
            return back()->with('warning', 'Izin embed belum bisa dipastikan. '.$info['error']);
        }
        $showcase->update(['embeddable' => $info['embeddable']]);

        return back()->with('success', $info['embeddable'] ? 'Live preview diizinkan.' : 'Website tidak mengizinkan live preview.');
    }

    public function toggle(WebShowcase $showcase)
    {
        $showcase->update(['is_published' => ! $showcase->is_published]);

        return back()->with('success', $showcase->is_published ? 'Website dipublikasikan.' : 'Website dijadikan Draft.');
    }

    public function destroy(WebShowcase $showcase, GoogleDrive $drive)
    {
        $file = $showcase->thumbnail;
        $showcase->delete();
        $ok = $drive->delete($file);

        return back()->with('success', 'Website dihapus.'.($ok ? '' : ' File Drive belum terhapus, periksa log.'));
    }

    public function file(Request $request, DriveFile $file)
    {
        abort_unless($file->path === null, 404);
        abort_unless(auth()->check() || WebShowcase::where('thumbnail_id', $file->id)->where('is_published', true)->exists(), 404);

        // Ganti thumbnail = ID baru, jadi cache browser aman
        return MediaStream::drive($request, $file, ['Cache-Control' => 'private, max-age=3600']);
    }

    private function ownHost(string $url, Request $request): bool
    {
        $host = rtrim((string) parse_url($url, PHP_URL_HOST), '.');

        return strcasecmp($host, $request->getHost()) === 0
            || strcasecmp($host, (string) parse_url(config('app.url'), PHP_URL_HOST)) === 0;
    }

    private function inspect(WebsitePreview $preview, string $url, Request $request): array
    {
        $info = $preview->inspect($url);
        if ($this->ownHost($info['url'], $request)) {
            $info['embeddable'] = false;
        }

        return $info;
    }
}
