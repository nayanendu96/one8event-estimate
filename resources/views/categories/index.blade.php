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
                    <th>Category</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="dirRow" data-panel="{{ route('categories.edit', $category) }}">
                        <td>
                            <div class="entity">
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
                        <td colspan="2" class="empty">No categories yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> These names appear on quotation groups and vendor records. Click a category to edit or delete it.</p>
@endsection
