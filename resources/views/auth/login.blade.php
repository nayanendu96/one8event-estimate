<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v=11" rel="stylesheet">
</head>
<body class="loginBody">
    @include('partials.version-banner')
    <div class="loginWrap">
        <main class="loginCard">
            <div class="loginBrand">
                <span class="mark">W8</span>
                <span>Woan Eight Event</span>
            </div>
            <h1>Welcome back</h1>
            <p class="loginLead">Sign in to continue to quotations</p>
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
    </div>
</body>
</html>
