<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\MediaFiles;
use App\Support\Uploads;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    use \App\Http\Controllers\Concerns\StoresUploads;

    public function edit(Certificate $certificate)
    {
        return view('admin.certificates.edit', compact('certificate'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request), Uploads::messages(), Uploads::attributes());

        $this->withNewFiles(function (array &$stored) use ($request, $data) {
            if ($request->hasFile('image')) {
                $data['image'] = asset('storage/' . $this->storeUpload($request->file('image'), 'certificates', $stored));
            }
            if ($request->hasFile('pdf_file')) {
                $data['pdf_file'] = $this->storeUpload($request->file('pdf_file'), 'certificates', $stored);
            }

            Certificate::create($data);
        });

        return redirect()->route('admin.assets', 'certificate')->with('success', 'Sertifikat berhasil disimpan.');
    }

    public function update(Request $request, Certificate $certificate)
    {
        $data = $request->validate($this->rules($request), Uploads::messages(), Uploads::attributes());
        // Kolom URL gambar yang dikosongkan tidak boleh menghapus gambar lama
        if (! $request->hasFile('image') && empty($data['image'])) {
            unset($data['image']);
        }

        // Urutan aman: simpan file baru, perbarui database, baru hapus file lama
        $old = [$certificate->getRawOriginal('image'), $certificate->getRawOriginal('pdf_file')];
        $this->withNewFiles(function (array &$stored) use ($request, $certificate, $data) {
            if ($request->hasFile('image')) {
                $data['image'] = asset('storage/' . $this->storeUpload($request->file('image'), 'certificates', $stored));
            }
            if ($request->hasFile('pdf_file')) {
                $data['pdf_file'] = $this->storeUpload($request->file('pdf_file'), 'certificates', $stored);
            }

            throw_unless($certificate->update($data), \RuntimeException::class, 'Sertifikat gagal disimpan.');
        });

        $failed = MediaFiles::sync($old);

        return redirect()->route('admin.assets', 'certificate')->with('success', 'Perubahan sertifikat disimpan.' . MediaFiles::note($failed));
    }

    public function destroy(Certificate $certificate)
    {
        $files = [$certificate->getRawOriginal('image'), $certificate->getRawOriginal('pdf_file')];

        $certificate->delete();
        $failed = MediaFiles::sync($files);

        return back()->with('success', 'Sertifikat dihapus.' . MediaFiles::note($failed));
    }

    /** "image" boleh berupa file gambar atau URL http(s), sesuai form tambah. */
    private function rules(Request $request): array
    {
        return [
            'title'          => 'required|string|max:255',
            'issuer'         => 'required|string|max:255',
            'date'           => 'nullable|string|max:50',
            'image'          => $request->hasFile('image')
                ? 'file|image|mimes:jpeg,jpg,png,webp|'.Uploads::rule('certificate_image')
                : 'nullable|string|url:http,https|max:255',
            'pdf_file'       => 'nullable|file|mimes:pdf|'.Uploads::rule('certificate_pdf'),
            'credential_url' => 'nullable|url:http,https|max:255',
        ];
    }
}
