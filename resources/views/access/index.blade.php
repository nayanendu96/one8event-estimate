@extends('layouts.admin')

@section('title', 'Access')

@section('content')
<div class="pageHead">
    <h1>Access</h1>
    <button class="btn" type="submit" form="permission-form">Save permissions</button>
</div>

<p class="lead">Turn abilities on or off for each role. Everyone with that role gets the same permissions. New modules are added in <code>config/access.php</code> and show up in this table.</p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <p class="formError">{{ $errors->first() }}</p>
@endif

<form id="permission-form" method="post" action="{{ route('users.permissions') }}">
    @csrf
    @method('put')
    <div class="tableWrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Module</th>
                    <th>Ability</th>
                    @foreach ($roles as $roleLabel)
                        <th>{{ $roleLabel }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($modules as $moduleKey => $module)
                    @foreach ($module['abilities'] as $abilityKey => $ability)
                        <tr>
                            <td>{{ $module['label'] }}</td>
                            <td>
                                {{ $ability['label'] }}
                                <div class="abilityKey">{{ $moduleKey }}.{{ $abilityKey }}</div>
                            </td>
                            @foreach ($roles as $roleKey => $roleLabel)
                                @php $allowed = \App\Support\Access::allows($roleKey, $moduleKey.'.'.$abilityKey); @endphp
                                <td>
                                    <label class="permCheck">
                                        <input type="checkbox" name="grants[{{ $roleKey }}][{{ $moduleKey }}.{{ $abilityKey }}]" value="1" @checked($allowed) aria-label="{{ $roleLabel }}: {{ $ability['label'] }}">
                                        <span class="badge {{ $allowed ? 'is-yes' : 'is-no' }}">{{ $allowed ? 'On' : 'Off' }}</span>
                                    </label>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="{{ 2 + count($roles) }}" class="empty">No modules are defined in config/access.php.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.permCheck input').forEach(function (input) {
    input.addEventListener('change', function () {
        var badge = input.parentElement.querySelector('.badge');
        if (!badge) {
            return;
        }
        badge.textContent = input.checked ? 'On' : 'Off';
        badge.classList.toggle('is-yes', input.checked);
        badge.classList.toggle('is-no', !input.checked);
    });
});
</script>
@endpush
