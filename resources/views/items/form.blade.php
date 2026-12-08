@extends(request()->hasHeader('X-Panel') ? 'layouts.panel' : 'layouts.form')

@section('title', $item->exists ? 'Edit item' : 'Add item')
@section('panelTitle', $item->exists ? 'Edit item' : 'Add item')
@section('panelSub', $item->exists ? $item->item_name : 'Name, unit and the three rates')
@section('backUrl', route('items.index'))
@section('backLabel', 'Items')

@section('formBody')
<form id="recordForm" class="formCard" method="post" action="{{ route('items.save') }}">
    @csrf
    @if ($item->exists)
        <input type="hidden" name="id" value="{{ $item->id }}">
    @endif
    @if (!empty($carry['show_hidden']))
        <input type="hidden" name="show_hidden" value="1">
    @endif
    @if (!empty($carry['q']))
        <input type="hidden" name="q" value="{{ $carry['q'] }}">
    @endif

    <h2 class="sectionTitle">Item</h2>
    <label class="field">
        <span>Category</span>
        <select name="category_id" required>
            <option value="">Select category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id') <span class="formError">{{ $message }}</span> @enderror
    </label>
    <div class="fieldGrid">
        <label class="field">
            <span>Item name</span>
            <input type="text" name="item_name" value="{{ old('item_name', $item->item_name) }}" required maxlength="255">
            @error('item_name') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Unit</span>
            <input type="text" name="unit" value="{{ old('unit', $item->unit) }}" placeholder="Nos, sqft, day">
        </label>
    </div>

    <h2 class="sectionTitle">Rates</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>B2V rate</span>
            <input type="text" name="b2v_rate" value="{{ old('b2v_rate', $item->b2v_rate) }}" inputmode="decimal">
        </label>
        <label class="field">
            <span>B2B rate</span>
            <input type="text" name="b2b_rate" value="{{ old('b2b_rate', $item->b2b_rate) }}" inputmode="decimal">
        </label>
        <label class="field">
            <span>D2C rate</span>
            <input type="text" name="d2c_rate" value="{{ old('d2c_rate', $item->d2c_rate) }}" inputmode="decimal">
        </label>
    </div>
</form>
@endsection

@section('formFooter')
    @php
        $canSaveItem = $item->exists ? auth()->user()->allows('items.update') : auth()->user()->allows('items.add');
        $canHideItem = $item->exists && auth()->user()->allows('items.delete');
    @endphp
    @if ($canHideItem)
        <button class="btn danger" type="submit" form="recordHideForm" data-confirm="Hide this item from the list? It will no longer appear in autocomplete.">Hide item</button>
    @endif
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('items.index') }}" data-panel-close>Cancel</a>
    @if ($canSaveItem)
        <button class="btn" type="submit" form="recordForm">{{ $item->exists ? 'Save changes' : 'Add item' }}</button>
    @endif
    @if ($canHideItem)
        <form id="recordHideForm" method="post" action="{{ route('items.hide', $item->id) }}">
            @csrf
            @if (!empty($carry['show_hidden']))<input type="hidden" name="show_hidden" value="1">@endif
            @if (!empty($carry['q']))<input type="hidden" name="q" value="{{ $carry['q'] }}">@endif
        </form>
    @endif
@endsection
