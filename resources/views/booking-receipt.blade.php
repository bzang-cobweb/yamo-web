{{-- Le reçu d'une réservation, imprimable, sur un lien signé (décision 2026-12-10-calendrier-et-recu). --}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ __('offer::booking.receipt.title') }} {{ $reference }} — {{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <style>
            :root { color-scheme: light dark; --text: #1b1b18; --muted: #5f5f5a; --bg: #fdfdfc; --line: #e3e3e0; --primary: {{ \App\Support\Brand::PRIMARY }}; }
            @media (prefers-color-scheme: dark) { :root { --text: #ededec; --muted: #a1a09a; --bg: #0a0a0a; --line: #2a2a28; --primary: {{ \App\Support\Brand::PRIMARY_ON_DARK }}; } }
            @media print { :root { --text: #000; --muted: #444; --bg: #fff; --line: #ccc; } .print { display: none; } }
            * { box-sizing: border-box; }
            body { margin: 0; background: var(--bg); color: var(--text); font-family: system-ui, -apple-system, sans-serif; line-height: 1.5; }
            main { max-width: 36rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
            .logo { display: block; width: 7rem; height: auto; margin: 0 0 1.5rem; }
            h1 { font-size: 1.4rem; margin: 0 0 .25rem; }
            .muted { color: var(--muted); font-size: .9rem; margin: 0; }
            h2 { font-size: 1.1rem; margin: 1.5rem 0 .5rem; }
            dl { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: .4rem 1rem; }
            dt { color: var(--muted); }
            dd { margin: 0; text-align: right; font-variant-numeric: tabular-nums; }
            .total dt, .total dd { font-weight: 700; color: var(--text); border-top: 1px solid var(--line); padding-top: .4rem; }
            .print { margin-top: 2rem; background: var(--primary); color: #fff; border: 0; border-radius: .5rem; padding: .7rem 1.2rem; font: inherit; }
        </style>
    </head>
    <body>
        <main>
            {{-- Le logo, comme la page d'accueil ; en couleur à l'impression (décision 2026-12-12-recu-logo). --}}
            <picture>
                <source srcset="{{ asset('images/logo/stay-mot-inverse.svg') }}" media="screen and (prefers-color-scheme: dark)">
                <img class="logo" src="{{ asset('images/logo/stay-mot-couleur.svg') }}" alt="{{ config('app.name') }}" width="165" height="69">
            </picture>
            <h1>{{ __('offer::booking.receipt.title') }}</h1>
            <p class="muted">{{ __('offer::booking.receipt.reference', ['reference' => $reference]) }} · {{ __('offer::booking.receipt.issued', ['date' => $issued]) }}</p>

            <h2>{{ $offer }}</h2>
            <dl>
                <dt>{{ __('offer::booking.receipt.when') }}</dt><dd>{{ $when }}</dd>
                <dt>{{ __('offer::booking.receipt.status') }}</dt><dd>{{ $status }}</dd>
                <dt>{{ __('offer::booking.lines.member') }}</dt><dd>{{ $guest }}</dd>
                <dt>{{ __('offer::booking.space.host') }}</dt><dd>{{ $host }}</dd>
                @if ($guests !== null)
                    <dt>{{ __('offer::booking.receipt.guests') }}</dt><dd>{{ $guests }}</dd>
                @endif
            </dl>

            @if ($lines !== [])
                <h2>{{ __('offer::booking.space.price') }}</h2>
                <dl>
                    @foreach ($lines as $line)
                        <div style="display: contents" @class(['total' => $loop->last])>
                            <dt>{{ $line['label'] }}</dt><dd>{{ $line['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            <button class="print" type="button" onclick="window.print()">{{ __('offer::booking.receipt.print') }}</button>
        </main>
    </body>
</html>
