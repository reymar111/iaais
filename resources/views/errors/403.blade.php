<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 – Forbidden | IAAIS</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
            background: oklch(0.97 0 0);
            color: oklch(0.145 0 0);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .card {
            background: #fff;
            border: 1px solid oklch(0.9 0 0);
            border-radius: 0.75rem;
            padding: 3rem 2.5rem;
            max-width: 28rem;
            width: 100%;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,.06);
        }
        .code {
            font-size: 4rem;
            font-weight: 700;
            line-height: 1;
            color: oklch(0.577 0.245 27.325); /* destructive red */
            margin-bottom: 0.5rem;
        }
        h1 { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.75rem; }
        p  { font-size: 0.875rem; color: oklch(0.556 0 0); margin-bottom: 1.5rem; line-height: 1.6; }
        a  {
            display: inline-block;
            background: oklch(0.205 0 0);
            color: #fff;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            border-radius: 0.375rem;
            text-decoration: none;
        }
        a:hover { opacity: 0.85; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">403</div>
        <h1>Access Denied</h1>
        <p>{{ $exception->getMessage() ?: 'You do not have permission to access this page.' }}</p>
        <a href="{{ url('/') }}">Go back home</a>
    </div>
</body>
</html>
