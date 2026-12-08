@extends('layouts.settings')

@section('title', 'Settings - Item categories')

@section('settings')
<section class="card">
    <div class="cardHead">
        <h2>Item categories <span class="cardNote">{{ $categories->count() }} {{ \Illuminate\Support\Str::plural('category', $categories->count()) }}</span></h2>
        <a class="btn" href="{{ route('categories.create') }}" data-panel="{{ route('categories.create') }}"><i class="fa-solid fa-plus"></i> Add category</a>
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
                            <span class="dragHandle" draggable="true" title="Drag to reorder" aria-label="Drag to reorder"><i class="fa-solid fa-grip-vertical"></i></span>
                        </td>
                        <td>
                            <div class="entity" data-panel="{{ route('categories.edit', $category) }}">
                                <span class="avatarInit" style="--hue: {{ crc32(mb_strtolower($category->name)) % 360 }}"><i class="fa-solid fa-tag"></i></span>
                                <div class="entityText">{{ $category->name }}</div>
                            </div>
                        </td>
                        <td class="actionsCell">
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    <a href="{{ route('categories.edit', $category) }}" data-panel="{{ route('categories.edit', $category) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                    <form method="post" action="{{ route('categories.destroy', $category) }}">
                                        @csrf
                                        <button class="is-danger" type="submit" data-confirm="Delete {{ $category->name }}?"><i class="fa-solid fa-trash"></i><span>Delete</span></button>
                                    </form>
                                </div>
                            </div>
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
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Drag a category to set the order used on quotations. Click a name to edit or delete it.</p>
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
