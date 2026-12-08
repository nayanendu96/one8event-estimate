@extends('layouts.settings')

@section('settings')
<p class="crumbs">
    <a href="@yield('backUrl')">@yield('backLabel')</a> / <strong>@yield('panelTitle')</strong>
</p>

@if ($errors->any())
    <p class="formError">Fix the highlighted fields.</p>
@endif

<div class="card">
    <div class="cardHead">
        <h2>@yield('panelTitle')</h2>
    </div>
    <div class="cardBody">
        @yield('formBody')
    </div>
    <div class="panelFoot">
        @yield('formFooter')
    </div>
</div>
@endsection
