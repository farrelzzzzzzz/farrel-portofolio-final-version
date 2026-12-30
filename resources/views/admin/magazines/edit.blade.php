@extends('admin.layouts.app')

@section('content')
<div class="ad-page">
    <h1>Edit Magazine</h1>
    <div class="ad-card">@include('admin.forms.magazine', ['magazine' => $magazine])</div>
</div>
@endsection
