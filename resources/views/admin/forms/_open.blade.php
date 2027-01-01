<form class="af" data-asset-form method="POST" action="{{ $action }}" enctype="multipart/form-data"
    data-max-post="{{ \App\Support\Uploads::direct() ? 0 : \App\Support\Uploads::iniBytes('post_max_size') }}"
    @if(\App\Support\Uploads::direct()) data-direct="{{ route('admin.uploads.session') }}" @endif>
    @csrf
    @if($editing) @method('PUT') @endif
