@props(['name', 'spec', 'label', 'required' => false, 'current' => null, 'hint' => null, 'media' => null])
@php
    $ext = \App\Support\Uploads::SPECS[$spec]['ext'];
    $max = \App\Support\Uploads::maxBytes($spec);
@endphp
<div class="af-group af-upload" data-field="{{ $name }}">
    <label class="af-label">{{ $label }} @if($required)<em>*</em>@endif
        <input type="file" name="{{ $name }}" class="af-input" accept="{{ '.'.implode(',.', $ext) }}"
            data-ext="{{ implode(',', $ext) }}" data-max="{{ $max }}" @required($required) @if($media) multiple data-media="{{ $media }}" @endif>
    </label>
    <div class="af-hint">Format: {{ strtoupper(implode(', ', $ext)) }} · Maks. {{ \App\Support\Uploads::human($max) }}{{ $hint ? ' · '.$hint : '' }}</div>
    @if($current)<div class="af-hint">File saat ini: {{ basename($current) }} (kosongkan jika tidak diganti)</div>@endif
    <div class="af-picked" hidden></div>
    <div class="af-error" hidden></div>
</div>
