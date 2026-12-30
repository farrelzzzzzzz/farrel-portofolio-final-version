<form class="af" data-asset-form method="POST" action="{{ $action }}" enctype="multipart/form-data"
    data-max-post="{{ \App\Support\Uploads::iniBytes('post_max_size') }}">
    @csrf
    @if($editing) @method('PUT') @endif
