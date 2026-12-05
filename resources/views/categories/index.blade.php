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
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>
                            <div class="entity">
                                <span class="avatarInit" style="--hue: {{ crc32(mb_strtolower($category->name)) % 360 }}"><i class="fa-solid fa-tag"></i></span>
                                <div class="entityName">{{ $category->name }}</div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="empty">No categories yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> These names appear on quotation groups and vendor records.</p>
@endsection
