<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in</title>
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body class="loginBody">
    @include('partials.version-banner')
    <main class="loginCard">
        <h1>Woan Eight Event</h1>
        <p class="loginLead">Sign in to quotations</p>
        @if ($errors->any())
            <p class="formError">{{ $errors->first() }}</p>
        @endif
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <label>
                <span>Username</span>
                <input type="text" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit">Sign in</button>
        </form>
    </main>
</body>
</html>
