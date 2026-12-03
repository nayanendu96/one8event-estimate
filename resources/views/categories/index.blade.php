@extends('layouts.admin')

@section('title', 'Item categories')

@section('content')
<div class="pageHead">
    <h1>Item categories</h1>
</div>

<p class="lead">These names appear on quotation groups and vendor records.</p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <p class="formError">{{ $errors->first() }}</p>
@endif

<div class="tableWrap">
    <table class="data">
        <thead>
            <tr>
                <th>Category</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input form="category-form-new" type="text" name="name" value="{{ old('name') }}" placeholder="New category" maxlength="120" required>
                </td>
                <td>
                    <form id="category-form-new" method="post" action="{{ route('categories.store') }}">
                        @csrf
                        <button type="submit" class="btn">Add</button>
                    </form>
                </td>
            </tr>
            @forelse ($categories as $category)
                <tr>
                    <td>{{ $category->name }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="empty">No categories yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
