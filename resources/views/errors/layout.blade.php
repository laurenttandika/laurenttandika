<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — UWAKA SAFARI MOROGORO</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #FFFDF7; color: #292524; font-family: ui-sans-serif, system-ui, sans-serif; padding: 16px; box-sizing: border-box; }
        .box { max-width: 440px; width: 100%; text-align: center; background: #fff; border: 1px solid #e7e5e4; border-radius: 20px; padding: 40px 24px; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .code { font-family: Georgia, serif; font-size: 56px; font-weight: 700; color: #722F37; margin: 12px 0 0; }
        h1 { font-family: Georgia, serif; font-size: 24px; color: #5c262d; margin: 8px 0; }
        p { color: #57534e; line-height: 1.6; margin: 0 0 24px; }
        a { display: inline-block; background: #722F37; color: #fff; text-decoration: none; padding: 12px 22px; border-radius: 12px; font-weight: 600; font-size: 14px; }
    </style>
</head>
<body>
    <div class="box">
        <svg viewBox="0 0 24 32" width="24" height="32" aria-hidden="true"><rect x="9.5" y="1" width="5" height="30" rx="1" fill="#C9A227"/><rect x="2" y="8.5" width="20" height="5" rx="1" fill="#C9A227"/></svg>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Rudi Mwanzo</a>
    </div>
</body>
</html>
