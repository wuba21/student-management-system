<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} - {{ config('app.name') }}</title>
    <style>
        body { align-items: center; background: #ecf0f5; color: #333; display: flex; font: 16px Arial, sans-serif; justify-content: center; margin: 0; min-height: 100vh; }
        main { background: #fff; border-top: 4px solid #3c8dbc; border-radius: 3px; box-shadow: 0 2px 8px #0002; max-width: 560px; padding: 38px; text-align: center; }
        .code { color: #3c8dbc; font-size: 64px; font-weight: bold; margin: 0; }
        h1 { font-size: 24px; margin: 12px 0; }
        p { line-height: 1.6; }
        a { background: #3c8dbc; border-radius: 3px; color: #fff; display: inline-block; margin-top: 12px; padding: 10px 16px; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <p class="code">{{ $code }}</p>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
    <a href="{{ auth()->check() ? route('user.dashboard') : route('login') }}">{{ auth()->check() ? 'Return to dashboard' : 'Go to sign in' }}</a>
</main>
</body>
</html>
