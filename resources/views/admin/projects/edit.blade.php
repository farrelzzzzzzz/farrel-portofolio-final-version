@extends('admin.layouts.app')

@section('content')
<div class="ad-page">
    <h1>Edit Aset</h1>
    <div class="ad-card">@include('admin.forms.project', ['project' => $project])</div>
</div>
@endsection
