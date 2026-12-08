<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v=16" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/one8-logo.png') }}?v=1">
</head>
<body class="loginBody">
    @include('partials.version-banner')
    <div class="loginWrap">
        <main class="loginCard">
            <div class="loginBrand">
                <img src="{{ asset('images/one8-event-logo.png') }}?v=1" alt="One8 Event">
            </div>
            <h1>Welcome back</h1>
            <p class="loginLead">Sign in with your organization account to continue to quotations</p>
            @if ($errors->any())
                <p class="formError">{{ $errors->first() }}</p>
            @endif
            @if (empty($googleEnabled))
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
            @else
                <a class="btn secondary" style="display:flex;justify-content:center;align-items:center;gap:8px;text-decoration:none;margin-top:6px" href="{{ route('auth.google') }}">
                    <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.3l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.6A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.1.8-4.6l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.7l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.9l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                    Sign in with Google
                </a>
            @endif
        </main>
    </div>
</body>
</html>
