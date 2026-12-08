@extends('layouts.settings')

@section('title', 'Settings - Roles and access')

@section('settings')
<form id="permission-form" method="post" action="{{ route('users.permissions') }}">
    @csrf
    @method('put')
    <section class="card">
        <div class="cardHead">
            <h2>Roles <span class="cardNote">Turn abilities on or off for each role</span></h2>
            <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save permissions</button>
        </div>
        <div class="tableWrap">
            <table class="data permTable">
                <thead>
                    <tr>
                        <th>Permission</th>
                        @foreach ($roles as $roleLabel)
                            <th class="permCell">{{ $roleLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($modules as $moduleKey => $module)
                        <tr class="moduleRow">
                            <td colspan="{{ 1 + count($roles) }}">{{ $module['label'] }}</td>
                        </tr>
                        @foreach ($module['abilities'] as $abilityKey => $ability)
                            <tr>
                                <td>
                                    {{ $ability['label'] }}
                                    <div class="abilityKey">{{ $moduleKey }}.{{ $abilityKey }}</div>
                                </td>
                                @foreach ($roles as $roleKey => $roleLabel)
                                    @php $allowed = \App\Support\Access::allows($roleKey, $moduleKey.'.'.$abilityKey); @endphp
                                    <td class="permCell">
                                        <label class="permCheck">
                                            <input type="checkbox" name="grants[{{ $roleKey }}][{{ $moduleKey }}.{{ $abilityKey }}]" value="1" @checked($allowed) aria-label="{{ $roleLabel }}: {{ $ability['label'] }}">
                                            <span class="permMark"><i class="fa-solid fa-check is-on"></i><i class="fa-solid fa-minus is-off"></i></span>
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ 1 + count($roles) }}" class="empty">No modules are defined in config/access.php.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</form>
<p class="infoStrip"><i class="fa-solid fa-shield-halved"></i> Everyone with a role gets the same permissions. Open to edit only opens the form. Save changes is what writes it, so a role can add without being able to edit. Global vendor actions are separate from local vendors. Sheet sync needs add or save on global vendors.</p>
@endsection
