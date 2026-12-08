@extends(request()->hasHeader('X-Panel') ? 'layouts.panel' : 'layouts.form')

@section('title', $category->exists ? 'Edit item category' : 'Add item category')
@section('panelTitle', $category->exists ? 'Edit item category' : 'Add item category')
@section('panelSub', $category->exists ? $category->name : 'Shown on quotation groups and vendor records')
@section('backUrl', route('categories.index'))
@section('backLabel', 'Item categories')

@section('formBody')
<form id="recordForm" class="formCard" method="post" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
    @csrf
    <label class="field">
        <span>Category name</span>
        <input type="text" name="name" value="{{ old('name', $category->name) }}" maxlength="120" required placeholder="For example SOUND" autofocus>
        <span>Names are saved in capital letters.</span>
        @error('name') <span class="formError">{{ $message }}</span> @enderror
    </label>
</form>
@endsection

@section('formFooter')
    @php
        $canSaveCategory = $category->exists ? auth()->user()->allows('categories.update') : auth()->user()->allows('categories.add');
        $canDeleteCategory = $category->exists && auth()->user()->allows('categories.delete');
    @endphp
    @if ($canDeleteCategory)
        <button class="btn danger" type="submit" form="recordDeleteForm" data-confirm="Delete {{ $category->name }}?">Delete</button>
    @endif
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('categories.index') }}" data-panel-close>Cancel</a>
    @if ($canSaveCategory)
        <button class="btn" type="submit" form="recordForm">{{ $category->exists ? 'Save changes' : 'Add category' }}</button>
    @endif
    @if ($canDeleteCategory)
        <form id="recordDeleteForm" method="post" action="{{ route('categories.destroy', $category) }}">@csrf</form>
    @endif
@endsection
