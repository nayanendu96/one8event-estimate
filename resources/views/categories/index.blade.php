@extends('layouts.settings')

@section('title', 'Settings - Item categories')

@section('settings')
@php
    $canAddCategory = auth()->user()->allows('categories.add');
    $canOpenCategory = auth()->user()->allowsAny(['categories.edit', 'categories.update']);
    $canUpdateCategory = auth()->user()->allows('categories.update');
    $canDeleteCategory = auth()->user()->allows('categories.delete');
@endphp
<section class="card">
    <div class="cardHead">
        <h2>Item categories <span class="cardNote">{{ $categories->count() }} {{ \Illuminate\Support\Str::plural('category', $categories->count()) }}</span></h2>
        @if ($canAddCategory)
            <a class="btn" href="{{ route('categories.create') }}" data-panel="{{ route('categories.create') }}"><i class="fa-solid fa-plus"></i> Add category</a>
        @endif
    </div>
    <div class="tableWrap">
        <table class="data">
            <thead>
                <tr>
                    <th></th>
                    <th>Category</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="categoryOrder">
                @forelse ($categories as $category)
                    <tr data-id="{{ $category->id }}">
                        <td class="dragCell">
                            @if ($canUpdateCategory)
                                <span class="dragHandle" draggable="true" title="Drag to reorder" aria-label="Drag to reorder"><i class="fa-solid fa-grip-vertical"></i></span>
                            @endif
                        </td>
                        <td>
                            <div class="entity" @if ($canOpenCategory) data-panel="{{ route('categories.edit', $category) }}" @endif>
                                <span class="avatarInit" style="--hue: {{ crc32(mb_strtolower($category->name)) % 360 }}"><i class="fa-solid fa-tag"></i></span>
                                <div class="entityText">{{ $category->name }}</div>
                            </div>
                        </td>
                        <td class="actionsCell">
                            @if ($canOpenCategory || $canDeleteCategory)
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    @if ($canOpenCategory)
                                        <a href="{{ route('categories.edit', $category) }}" data-panel="{{ route('categories.edit', $category) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                    @endif
                                    @if ($canDeleteCategory)
                                    <form method="post" action="{{ route('categories.destroy', $category) }}">
                                        @csrf
                                        <button class="is-danger" type="submit" data-confirm="Delete {{ $category->name }}?"><i class="fa-solid fa-trash"></i><span>Delete</span></button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="empty">No categories yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@if ($canUpdateCategory)
    <p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Drag a category to set the order used on quotations. Click a name to edit it.</p>
@elseif ($canOpenCategory)
    <p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Click a category name to open it.</p>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        var body = document.getElementById('categoryOrder');

        if (!body) {
            return;
        }

        var dragging = null;
        var moved = false;
        var token = document.querySelector('meta[name="csrf-token"]');

        function rowFromPoint(x, y) {
            var nodes = document.elementsFromPoint ? document.elementsFromPoint(x, y) : [document.elementFromPoint(x, y)];

            for (var i = 0; i < nodes.length; i++) {
                var row = nodes[i] && nodes[i].closest ? nodes[i].closest('#categoryOrder tr[data-id]') : null;

                if (row && row !== dragging) {
                    return row;
                }
            }

            return null;
        }

        function saveOrder() {
            var ids = Array.prototype.map.call(body.querySelectorAll('tr[data-id]'), function (row) {
                return row.getAttribute('data-id');
            });

            fetch(@json(route('categories.reorder')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
                },
                body: JSON.stringify({ order: ids })
            });
        }

        body.addEventListener('pointerdown', function (event) {
            var handle = event.target.closest('.dragHandle');

            if (!handle || event.button !== 0) {
                return;
            }

            dragging = handle.closest('tr');

            if (!dragging) {
                return;
            }

            moved = false;
            dragging.classList.add('is-dragging');
            handle.setPointerCapture(event.pointerId);
            event.preventDefault();
        });

        body.addEventListener('pointermove', function (event) {
            if (!dragging) {
                return;
            }

            var row = rowFromPoint(event.clientX, event.clientY);

            if (!row || row === dragging) {
                return;
            }

            var rect = row.getBoundingClientRect();
            var after = event.clientY > rect.top + rect.height / 2;
            body.insertBefore(dragging, after ? row.nextSibling : row);
            moved = true;
        });

        function finishDrag() {
            if (!dragging) {
                return;
            }

            dragging.classList.remove('is-dragging');
            dragging = null;

            if (moved) {
                saveOrder();
            }
        }

        body.addEventListener('pointerup', finishDrag);
        body.addEventListener('pointercancel', finishDrag);
    })();
</script>
@endpush
