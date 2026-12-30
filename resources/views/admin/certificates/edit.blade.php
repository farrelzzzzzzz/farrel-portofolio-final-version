@extends('admin.layouts.app')

@section('content')
<div class="ad-page">
    <h1>Edit Sertifikat</h1>
    <div class="ad-card">@include('admin.forms.certificate', ['certificate' => $certificate])</div>
</div>
@endsection
