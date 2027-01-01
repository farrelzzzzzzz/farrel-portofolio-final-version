@php
    $project ??= null;
    $editing = (bool) $project;
    $category = old('category', $project->category ?? $category ?? 'Graphic Design');
    $filter = \App\Http\Controllers\ProjectController::filterKey($category);
    $value = fn (string $key) => $editing ? old($key, $project->{$key}) : '';
    // Field tampil bila sesuai kategori atau data lama sudah punya isinya
    // Form Tambah Image/Video: boleh pilih banyak file sekaligus
    $many = ! $editing && \App\Models\ProjectMedia::ready();
    $manyHint = 'Boleh pilih banyak file; yang pertama menjadi';
    $visible = fn (string $for, string $key) => $category === $for || ($editing && $project->{$key});
@endphp
@include('admin.forms._open', ['action' => $editing ? route('admin.projects.update', $project) : route('admin.projects.store')])
    <div class="af-group" data-field="title">
        <label class="af-label">Judul <em>*</em><input type="text" name="title" class="af-input" maxlength="255" required value="{{ $value('title') }}"></label>
        <div class="af-error" hidden></div>
    </div>

    @if($editing)
        <div class="af-group" data-field="category">
            <label class="af-label">Kategori
                <select name="category" class="af-input" data-category>
                    @foreach(\App\Http\Controllers\ProjectController::CATEGORY_MAP as $option)
                        <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <div class="af-error" hidden></div>
        </div>
    @else
        <input type="hidden" name="category" value="{{ $category }}">
    @endif

    <div class="af-group" data-field="status">
        <label class="af-label">Status
            <select name="status" class="af-input">
                @foreach(['Published', 'Draft'] as $option)
                    <option value="{{ $option }}" @selected($value('status') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <div class="af-error" hidden></div>
    </div>

    <x-admin.file name="thumbnail" spec="thumbnail" :label="$category === 'Graphic Design' ? 'Gambar utama' : 'Thumbnail (opsional)'"
        :required="! $editing && $category === 'Graphic Design'" :current="$project?->thumbnail"
        :media="$many && $category === 'Graphic Design' ? 'image' : null" :hint="$many && $category === 'Graphic Design' ? $manyHint.' cover' : null" />

    @if($editing || $category === '3D Design')
        <div data-for="3D Design" @if(! $visible('3D Design', 'model_file')) hidden @endif>
            <x-admin.file name="model_file" spec="model_file" label="File model 3D" :required="! $editing" :current="$project?->model_file"
                hint="Disarankan GLB; BLEND tidak bisa di-preview tanpa konversi" />
        </div>
    @endif

    @if($editing || $category === 'Animation')
        <div data-for="Animation" @if(! $visible('Animation', 'video_file')) hidden @endif>
            <x-admin.file name="video_file" spec="video_file" label="File video" :required="! $editing" :current="$project?->video_file"
                :media="$many ? 'video' : null" :hint="$many ? $manyHint.' video utama' : null" />
        </div>
    @endif

    @foreach(['UI/UX Design' => ['figma_url', 'URL embed Figma', 'https://www.figma.com/embed?...'], 'Canva' => ['canva_url', 'URL Canva', 'https://www.canva.com/design/...']] as $for => [$key, $label, $placeholder])
        @if($editing || $category === $for)
            <div class="af-group" data-field="{{ $key }}" data-for="{{ $for }}" @if(! $visible($for, $key)) hidden @endif>
                <label class="af-label">{{ $label }} @unless($editing)<em>*</em>@endunless
                    <input type="url" name="{{ $key }}" class="af-input" placeholder="{{ $placeholder }}" value="{{ $value($key) }}" @required(! $editing)>
                </label>
                <div class="af-error" hidden></div>
            </div>
        @endif
    @endforeach

    @if($editing)
        <x-admin.file name="pdf_file" spec="project_pdf" label="Lampiran PDF (opsional)" :current="$project->pdf_file" />
        <div class="af-group" data-field="short_description">
            <label class="af-label">Deskripsi singkat<textarea name="short_description" class="af-input" rows="2">{{ $value('short_description') }}</textarea></label>
            <div class="af-error" hidden></div>
        </div>
    @endif

    <div class="af-group" data-field="description">
        <label class="af-label">Deskripsi<textarea name="description" class="af-input" rows="3">{{ $value('description') }}</textarea></label>
        <div class="af-error" hidden></div>
    </div>
@include('admin.forms._close')
