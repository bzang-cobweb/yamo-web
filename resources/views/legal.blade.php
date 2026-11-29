{{-- Un texte juridique : les conditions d'utilisation ou la politique de confidentialité (décision 2026-11-29-consentements). --}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <style>
            :root { color-scheme: light dark; --text: #1b1b18; --muted: #5f5f5a; --bg: #fdfdfc; --primary: {{ \App\Support\Brand::PRIMARY }}; }
            @media (prefers-color-scheme: dark) { :root { --text: #ededec; --muted: #a1a09a; --bg: #0a0a0a; --primary: {{ \App\Support\Brand::PRIMARY_ON_DARK }}; } }
            * { box-sizing: border-box; }
            body { margin: 0; background: var(--bg); color: var(--text); font-family: system-ui, -apple-system, sans-serif; line-height: 1.6; }
            main { max-width: 44rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
            h1 { font-size: 1.5rem; line-height: 1.3; }
            h2 { font-size: 1.15rem; margin-top: 2rem; }
            a { color: var(--primary); }
            p, li { color: var(--text); }
            h1 + p { color: var(--muted); font-size: .9rem; }
        </style>
    </head>
    <body>
        <main>{!! $html !!}</main>
    </body>
</html>
