@extends(request()->hasHeader('X-Panel') ? 'layouts.panel' : 'layouts.form')

@section('title', 'Add item category')
@section('panelTitle', 'Add item category')
@section('panelSub', 'Shown on quotation groups and vendor records')
@section('backUrl', route('categories.index'))
@section('backLabel', 'Item categories')

@section('formBody')
<form id="recordForm" class="formCard" method="post" action="{{ route('categories.store') }}">
    @csrf
    <label class="field">
        <span>Category name</span>
        <input type="text" name="name" value="{{ old('name') }}" maxlength="120" required placeholder="For example SOUND">
        <span>Names are saved in capital letters.</span>
        @error('name') <span class="formError">{{ $message }}</span> @enderror
    </label>
</form>
@endsection

@section('formFooter')
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('categories.index') }}" data-panel-close>Cancel</a>
    <button class="btn" type="submit" form="recordForm">Add category</button>
@endsection
