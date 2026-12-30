@php
    $certificate ??= null;
    $editing = (bool) $certificate;
    $filter = 'certificate';
    $value = fn (string $key) => $editing ? old($key, $certificate->{$key}) : '';
@endphp
@include('admin.forms._open', ['action' => $editing ? route('admin.certificates.update', $certificate) : route('admin.certificates.store')])
    @foreach(['title' => ['Judul', true, 255], 'issuer' => ['Penerbit', true, 255], 'date' => ['Tanggal / tahun', false, 50]] as $key => [$label, $required, $max])
        <div class="af-group" data-field="{{ $key }}">
            <label class="af-label">{{ $label }} @if($required)<em>*</em>@endif
                <input type="text" name="{{ $key }}" class="af-input" maxlength="{{ $max }}" value="{{ $value($key) }}" @required($required)>
            </label>
            <div class="af-error" hidden></div>
        </div>
    @endforeach
    <x-admin.file name="pdf_file" spec="certificate_pdf" label="File sertifikat (PDF)" :required="! $editing" :current="$certificate?->pdf_file" />
    <x-admin.file name="image" spec="certificate_image" label="Gambar thumbnail (opsional)" :current="$certificate?->image" />
    <div class="af-group" data-field="image">
        <label class="af-label">Atau URL gambar
            <input type="url" name="image" class="af-input" maxlength="255" placeholder="https://...">
        </label>
        <div class="af-hint">Diabaikan jika file gambar dipilih.</div>
        <div class="af-error" hidden></div>
    </div>
    <div class="af-group" data-field="credential_url">
        <label class="af-label">URL verifikasi kredensial
            <input type="url" name="credential_url" class="af-input" maxlength="255" value="{{ $value('credential_url') }}">
        </label>
        <div class="af-error" hidden></div>
    </div>
@include('admin.forms._close')
