<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web-GMS</title>
    <style>
        :root {
            --page-bg: #e5e7eb;
            --card-bg: #f3f4f6;
            --text-main: #1f3554;
            --text-muted: #334155;
            --border: #c3cad5;
            --primary: #1e2c44;
            --primary-hover: #162236;
            --primary-contrast: #f8fafc;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: var(--page-bg);
            color: var(--text-main);
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 700px;
            padding: 24px;
            text-align: center;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        }

        h1 {
            margin: 0 0 16px;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-main);
        }

        p {
            margin: 0 0 24px;
            line-height: 1.6;
            color: var(--text-muted);
        }

        .login-btn {
            display: inline-block;
            padding: 10px 20px;
            border: 1px solid var(--primary);
            background: var(--primary);
            color: var(--primary-contrast);
            text-decoration: none;
            font-weight: 600;
            border-radius: 8px;
        }

        .login-btn:hover,
        .login-btn:focus {
            background: var(--primary-hover);
            color: var(--primary-contrast);
        }
    </style>
</head>
<body>
    <main class="container">
        <h1>Web-GMS</h1>
        <p>
            This is a minimal placeholder page for Web-GMS. Content will be expanded later as core modules and workflows are finalized.
        </p>

        @if (Route::has('login'))
            <a href="{{ route('login') }}" class="login-btn">Login</a>
        @endif
    </main>
</body>
</html>
