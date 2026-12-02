@extends('layouts.admin')

@section('title', 'All Items')

@section('content')
<div class="pageHead">
    <h1>All Items</h1>
    <a class="btn" href="{{ route('estimates.index') }}">Quotations</a>
</div>

<div class="toolbar">
    <form method="get" action="{{ route('items.index') }}">
        @if ($showHidden)
            <input type="hidden" name="show_hidden" value="1">
        @endif
        <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Search items...">
        <button type="submit" class="btn">Search</button>
        @if ($searchQuery !== '')
            <a class="btn" href="{{ route('items.index', $showHidden ? ['show_hidden' => 1] : []) }}">Clear</a>
        @endif
    </form>
    @if ($showHidden)
        <a class="btn" href="{{ route('items.index', array_filter(['q' => $searchQuery])) }}">Hide Hidden Items</a>
    @else
        <a class="btn" href="{{ route('items.index', array_filter(['show_hidden' => 1, 'q' => $searchQuery])) }}">Show Hidden Items</a>
    @endif
</div>

<div class="tableWrap">
    <table class="data">
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Unit</th>
                <th>B2B Rate</th>
                <th>D2C Rate</th>
                <th>B2V Rate</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input form="item-form-new" type="text" name="item_name" placeholder="New item name" required></td>
                <td><input form="item-form-new" type="text" name="unit" placeholder="Unit"></td>
                <td><input form="item-form-new" type="text" name="b2b_rate" placeholder="B2B"></td>
                <td><input form="item-form-new" type="text" name="d2c_rate" placeholder="D2C"></td>
                <td><input form="item-form-new" type="text" name="b2v_rate" placeholder="B2V"></td>
                <td>
                    <form id="item-form-new" method="post" action="{{ route('items.save') }}">
                        @csrf
                        @if ($showHidden)<input type="hidden" name="show_hidden" value="1">@endif
                        @if ($searchQuery !== '')<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                        <button type="submit" class="btn">Add Item</button>
                    </form>
                </td>
            </tr>
            @forelse ($items as $item)
                @php
                    $formId = 'item-form-'.$item->id;
                    $isHidden = (int) $item->is_hidden === 1;
                @endphp
                <tr class="{{ $isHidden ? 'is-muted' : '' }}">
                    <td><input form="{{ $formId }}" type="text" name="item_name" value="{{ $item->item_name }}" required></td>
                    <td><input form="{{ $formId }}" type="text" name="unit" value="{{ $item->unit }}"></td>
                    <td><input form="{{ $formId }}" type="text" name="b2b_rate" value="{{ $item->b2b_rate }}"></td>
                    <td><input form="{{ $formId }}" type="text" name="d2c_rate" value="{{ $item->d2c_rate }}"></td>
                    <td><input form="{{ $formId }}" type="text" name="b2v_rate" value="{{ $item->b2v_rate }}"></td>
                    <td>
                        <div class="actions">
                            @if ($isHidden)
                                <span class="badge is-hidden">Hidden</span>
                                <form method="post" action="{{ route('items.restore', $item->id) }}">
                                    @csrf
                                    @if ($showHidden)<input type="hidden" name="show_hidden" value="1">@endif
                                    @if ($searchQuery !== '')<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                                    <button type="submit" class="btn">Restore</button>
                                </form>
                            @else
                                <form id="{{ $formId }}" method="post" action="{{ route('items.save') }}">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $item->id }}">
                                    @if ($showHidden)<input type="hidden" name="show_hidden" value="1">@endif
                                    @if ($searchQuery !== '')<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                                    <button type="submit" class="btn">Save</button>
                                </form>
                                <form method="post" action="{{ route('items.hide', $item->id) }}" onsubmit="return confirm('Hide this item from the list? It will no longer appear in autocomplete.');">
                                    @csrf
                                    @if ($showHidden)<input type="hidden" name="show_hidden" value="1">@endif
                                    @if ($searchQuery !== '')<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                                    <button type="submit" class="iconBtn" title="Hide" aria-label="Hide"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">No items found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
