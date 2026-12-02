@extends('layouts.admin')

@section('title', 'Parties')

@section('content')
<div class="pageHead">
    <h1>Parties</h1>
    <a class="btn" href="{{ route('parties.create') }}">Add party</a>
</div>

<p class="lead">Businesses used on quotations, with GST details and contact people.</p>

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
                <th>Business name</th>
                <th>Short name</th>
                <th>GSTIN</th>
                <th>State</th>
                <th>Contacts</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($parties as $party)
                <tr>
                    <td>{{ $party->business_name }}</td>
                    <td>{{ $party->business_shortname }}</td>
                    <td>{{ $party->gstin ?: '—' }}</td>
                    <td>{{ $party->state ?: '—' }}</td>
                    <td>{{ $party->contacts_count }}</td>
                    <td>
                        <div class="actions">
                            <a class="btn" href="{{ route('parties.edit', $party) }}">Edit</a>
                            <form class="deleteParty" method="post" action="{{ route('parties.destroy', $party) }}" data-name="{{ $party->business_name }}">
                                @csrf
                                <button class="btn" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">No parties yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.deleteParty').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm('Delete ' + form.dataset.name + '?')) {
                event.preventDefault();
            }
        });
    });
</script>
@endpush
