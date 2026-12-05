@extends('layouts.admin')

@section('content')
<div class="settingsHead">
    <h1>Settings</h1>
    <p>Build it to fit your business: people, access, parties, vendors and items.</p>
</div>

@include('partials.settings-tabs')

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any() && ! $__env->hasSection('formBody'))
    <p class="formError">{{ $errors->first() }}</p>
@endif

@yield('settings')
@endsection
