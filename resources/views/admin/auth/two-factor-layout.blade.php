<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ \App\Models\PlatformSetting::getBrandName() }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: #FAF7F3; font-family: 'Open Sans', 'Segoe UI', Roboto, Arial, sans-serif; color: #2C2824; line-height: 1.6; }
        main { width: 100%; max-width: 460px; background: #FFF; border: 1px solid #E5DCCD; border-radius: 16px; padding: 28px; }
        h1 { font-size: 21px; margin: 0 0 8px; }
        p { margin: 0 0 14px; font-size: 14px; color: #6E685F; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 6px; }
        input { width: 100%; padding: 12px; font-size: 16px; border: 1px solid #D8CEBD; border-radius: 10px; }
        input:focus-visible, button:focus-visible, a:focus-visible { outline: 3px solid #C5A880; outline-offset: 2px; }
        button { width: 100%; margin-top: 18px; padding: 12px; border: 0; border-radius: 10px; background: #8C6A3B; color: #FFF; font-size: 15px; font-weight: 600; cursor: pointer; }
        button.danger { background: #85182A; }
        button.link { background: none; color: #8C6A3B; margin-top: 8px; }
        .alert { padding: 10px 14px; border-radius: 10px; font-size: 14px; margin-bottom: 14px; }
        .alert--error { background: #FDECEC; color: #85182A; }
        .alert--ok { background: #EDF7EE; color: #1B5E20; }
        code { font-family: Consolas, monospace; font-size: 15px; word-break: break-all; }
        .codes { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 14px; background: #FAF7F3; border-radius: 10px; margin-bottom: 14px; }
        canvas { display: block; margin: 0 auto 14px; max-width: 100%; }
    </style>
</head>
<body>
    <main>
        @foreach (['error' => 'alert--error', 'success' => 'alert--ok'] as $key => $class)
            @if (session($key))
                <div class="alert {{ $class }}" role="alert">{{ session($key) }}</div>
            @endif
        @endforeach
        @if ($errors->any())
            <div class="alert alert--error" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
