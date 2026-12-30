@php
    $magazine ??= null;
    $editing = (bool) $magazine;
    $filter = 'magazine';
@endphp
@include('admin.forms._open', ['action' => $editing ? route('admin.magazines.update', $magazine) : route('admin.magazines.store')])
    <div class="af-group" data-field="title">
        <label class="af-label">Judul <em>*</em><input type="text" name="title" class="af-input" maxlength="255" required value="{{ $editing ? old('title', $magazine->title) : '' }}"></label>
        <div class="af-error" hidden></div>
    </div>
    <x-admin.file name="pdf" spec="magazine_pdf" label="File PDF" :required="! $editing" :current="$magazine?->pdf_path" />
    <x-admin.file name="cover_image" spec="magazine_cover" label="Cover (opsional)" :current="$magazine?->cover_image_path" />
    <div class="af-group" data-field="description">
        <label class="af-label">Deskripsi<textarea name="description" class="af-input" rows="3">{{ $editing ? old('description', $magazine->description) : '' }}</textarea></label>
        <div class="af-error" hidden></div>
    </div>
@include('admin.forms._close')
