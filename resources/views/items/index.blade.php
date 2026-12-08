@extends('layouts.settings')

@section('title', 'Settings - Items')

@section('settings')
@php
    $carryParams = array_filter(['show_hidden' => $showHidden ? 1 : null, 'q' => $searchQuery !== '' ? $searchQuery : null]);
    $canAdd = auth()->user()->allows('items.add');
    $canOpen = auth()->user()->allowsAny(['items.edit', 'items.update']);
    $canDelete = auth()->user()->allows('items.delete');
@endphp
<section class="card">
    <div class="cardHead">
        <h2>Items <span class="cardNote">{{ $items->count() }} shown</span></h2>
        @if ($canAdd)
            <a class="btn" href="{{ route('items.create', $carryParams) }}" data-panel="{{ route('items.create', $carryParams) }}"><i class="fa-solid fa-plus"></i> Add item</a>
        @endif
    </div>

    <div class="dirToolbar">
        <form method="get" action="{{ route('items.index') }}" style="display:flex; gap:8px; align-items:center; flex-wrap:nowrap; flex:0 0 auto; margin:0">
            @if ($showHidden)
                <input type="hidden" name="show_hidden" value="1">
            @endif
            <div class="searchBox">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Search items" autocomplete="off">
            </div>
            <button type="submit" class="btn secondary">Search</button>
            @if ($searchQuery !== '')
                <a class="btn secondary" href="{{ route('items.index', $showHidden ? ['show_hidden' => 1] : []) }}">Clear</a>
            @endif
        </form>
        <span class="dirCount">
            @if ($showHidden)
                <a class="btn secondary small" href="{{ route('items.index', array_filter(['q' => $searchQuery])) }}">Hide hidden items</a>
            @else
                <a class="btn secondary small" href="{{ route('items.index', array_filter(['show_hidden' => 1, 'q' => $searchQuery])) }}">Show hidden items</a>
            @endif
        </span>
    </div>

    <div class="tableWrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th class="num">B2V rate</th>
                    <th class="num">B2B rate</th>
                    <th class="num">D2C rate</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php $isHidden = (int) $item->is_hidden === 1; @endphp
                    <tr class="{{ $isHidden ? 'is-muted' : 'dirRow' }}" @if (!$isHidden && $canOpen) data-panel="{{ route('items.edit', array_merge(['id' => $item->id], $carryParams)) }}" @endif>
                        <td>
                            <div class="entityName">{{ $item->item_name }}</div>
                            @if ($isHidden)
                                <span class="badge is-hidden">Hidden</span>
                            @endif
                        </td>
                        <td>{{ $item->category->name ?? '—' }}</td>
                        <td>{{ $item->unit ?: '—' }}</td>
                        <td class="num">{{ $item->b2v_rate !== '' && $item->b2v_rate !== null ? $item->b2v_rate : '—' }}</td>
                        <td class="num">{{ $item->b2b_rate !== '' && $item->b2b_rate !== null ? $item->b2b_rate : '—' }}</td>
                        <td class="num">{{ $item->d2c_rate !== '' && $item->d2c_rate !== null ? $item->d2c_rate : '—' }}</td>
                        <td class="actionsCell">
                            @if (($isHidden && $canDelete) || (!$isHidden && ($canOpen || $canDelete)))
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    @if ($isHidden)
                                        @if ($canDelete)
                                        <form method="post" action="{{ route('items.restore', $item->id) }}">
                                            @csrf
                                            @if ($showHidden)<input type="hidden" name="show_hidden" value="1">@endif
                                            @if ($searchQuery !== '')<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                                            <button type="submit"><i class="fa-solid fa-rotate-left"></i><span>Restore</span></button>
                                        </form>
                                        @endif
                                    @else
                                        @if ($canOpen)
                                            <a href="{{ route('items.edit', array_merge(['id' => $item->id], $carryParams)) }}" data-panel="{{ route('items.edit', array_merge(['id' => $item->id], $carryParams)) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                        @endif
                                        @if ($canDelete)
                                        <form method="post" action="{{ route('items.hide', $item->id) }}">
                                            @csrf
                                            @if ($showHidden)<input type="hidden" name="show_hidden" value="1">@endif
                                            @if ($searchQuery !== '')<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                                            <button class="is-danger" type="submit" data-confirm="Hide this item from the list? It will no longer appear in autocomplete."><i class="fa-solid fa-eye-slash"></i><span>Hide</span></button>
                                        </form>
                                        @endif
                                    @endif
                                </div>
                            </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">No items found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Each item belongs to a category. Choosing it on a quotation files it under that heading, in the category order. Hidden items stay out of the suggestions but can be restored.</p>
@endsection
