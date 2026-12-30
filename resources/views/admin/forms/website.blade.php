@php
    $site ??= null;
    $editing = (bool) $site;
    $filter = 'website';
    $value = fn (string $key) => $editing ? old($key, $site->{$key}) : '';
@endphp
@include('admin.forms._open', ['action' => $editing ? route('admin.showcase.update', $site) : route('admin.showcase.store')])
    @foreach(['url' => ['URL website', 'url', true, 2048], 'title' => ['Nama website', 'text', true, 255]] as $key => [$label, $type, $required, $max])
        <div class="af-group" data-field="{{ $key }}">
            <label class="af-label">{{ $label }} <em>*</em>
                <input type="{{ $type }}" name="{{ $key }}" class="af-input" maxlength="{{ $max }}" required value="{{ $value($key) }}">
            </label>
            <div class="af-error" hidden></div>
        </div>
    @endforeach
    <div class="af-group" data-field="description">
        <label class="af-label">Deskripsi singkat<textarea name="description" class="af-input" rows="3" maxlength="5000">{{ $value('description') }}</textarea></label>
        <div class="af-hint">Tampilan website memakai live preview, jadi tidak perlu mengunggah thumbnail.</div>
        <div class="af-error" hidden></div>
    </div>
    @foreach(['category' => ['Kategori', 60], 'technologies' => ['Teknologi', 255]] as $key => [$label, $max])
        <div class="af-group" data-field="{{ $key }}">
            <label class="af-label">{{ $label }}<input type="text" name="{{ $key }}" class="af-input" maxlength="{{ $max }}" value="{{ $value($key) }}"></label>
            <div class="af-error" hidden></div>
        </div>
    @endforeach
    <div class="af-group" data-field="sort_order">
        <label class="af-label">Urutan tampilan<input type="number" name="sort_order" class="af-input" min="0" max="100000" value="{{ $value('sort_order') }}"></label>
        <div class="af-hint">Angka kecil tampil lebih dulu.</div>
        <div class="af-error" hidden></div>
    </div>
    <div class="af-group" data-field="is_published">
        <label class="af-label">Status
            <select name="is_published" class="af-input">
                <option value="0">Draft</option>
                <option value="1" @selected($editing && $site->is_published)>Published</option>
            </select>
        </label>
        <div class="af-error" hidden></div>
    </div>
@include('admin.forms._close')
