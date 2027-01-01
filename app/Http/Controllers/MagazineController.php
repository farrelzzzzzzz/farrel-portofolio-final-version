<?php

namespace App\Http\Controllers;

use App\Models\Magazine;
use App\Services\MediaFiles;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MagazineController extends Controller
{
    use \App\Http\Controllers\Concerns\StoresUploads;

    public function portfolioIndex()
    {
        $magazines = Magazine::latest()->get();
        return view('portfolio.magazines.index', compact('magazines'));
    }

    public function index()
    {
        return redirect()->route('admin.assets', 'magazine');
    }

    public function create()
    {
        // Satu jalur tambah aset: form di dashboard
        return redirect()->route('admin.dashboard', ['add' => 'magazine']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|'.Uploads::rule('magazine_cover'),
            'pdf' => 'required|mimes:pdf|'.Uploads::rule('magazine_pdf'),
        ], Uploads::messages(), Uploads::attributes());

        $this->withNewFiles(function (array &$stored) use ($request) {
            Magazine::create([
                'title' => $request->title,
                'description' => $request->description,
                'pdf_path' => $this->storeUpload($request->file('pdf'), 'magazines', $stored),
                'cover_image_path' => $request->hasFile('cover_image')
                    ? $this->storeUpload($request->file('cover_image'), 'magazines/covers', $stored)
                    : null,
            ]);
        });

        return redirect()->route('admin.assets', 'magazine')->with('success', 'Majalah berhasil disimpan.');
    }

    public function edit(Magazine $magazine)
    {
        return view('admin.magazines.edit', compact('magazine'));
    }

    public function update(Request $request, Magazine $magazine)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|'.Uploads::rule('magazine_cover'),
            'pdf' => 'nullable|mimes:pdf|'.Uploads::rule('magazine_pdf'),
        ], Uploads::messages(), Uploads::attributes());

        $data = [
            'title' => $request->title,
            'description' => $request->description,
        ];

        // Urutan aman: simpan file baru, perbarui database, baru hapus file lama
        $old = [$magazine->cover_image_path, $magazine->pdf_path];
        $this->withNewFiles(function (array &$stored) use ($request, $magazine, $data) {
            if ($request->hasFile('cover_image')) {
                $data['cover_image_path'] = $this->storeUpload($request->file('cover_image'), 'magazines/covers', $stored);
            }
            if ($request->hasFile('pdf')) {
                $data['pdf_path'] = $this->storeUpload($request->file('pdf'), 'magazines', $stored);
            }

            throw_unless($magazine->update($data), \RuntimeException::class, 'Majalah gagal disimpan.');
        });

        $failed = MediaFiles::sync($old);

        return redirect()->route('admin.assets', 'magazine')->with('success', 'Perubahan majalah disimpan.' . MediaFiles::note($failed));
    }

    public function destroy(Magazine $magazine)
    {
        $files = [$magazine->pdf_path, $magazine->cover_image_path];

        $magazine->delete();
        $failed = MediaFiles::sync($files);

        return back()->with('success', 'Majalah dihapus.' . MediaFiles::note($failed));
    }

    public function show(Magazine $magazine)
    {
        \App\Support\Views::hit('magazine', $magazine->id);

        return view('portfolio.magazines.show', compact('magazine'));
    }

    /**
     * Stream the magazine PDF with proper HTTP Range support.
     * PHP's built-in dev server does not handle Range requests for static
     * files (it returns 200 + 0 bytes), which makes pdf.js throw "204".
     * Routing through PHP with BinaryFileResponse fixes that.
     */
    public function stream(Request $request, Magazine $magazine)
    {
        abort_unless($magazine->pdf_path, 404, 'Magazine PDF not found.');

        return \App\Services\MediaStream::respond($request, 'public', $magazine->pdf_path, ['Cache-Control' => 'public, max-age=3600']);
    }
}
