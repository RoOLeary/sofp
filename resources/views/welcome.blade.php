<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>PLÉ. Tickets — Busy Little Pixels</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts

    <style>
        :root {
            color-scheme: dark;
            --background: #18181b;
            --foreground: #fafafa;
            --muted: #a1a1aa;
            --accent: #ff4433;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            background: var(--background);
            color: var(--foreground);
            font-family: "Instrument Sans", system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        header, footer {
            padding: 28px clamp(24px, 5vw, 72px);
        }

        header {
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        a:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 5px;
        }

        .nav-link {
            color: var(--muted);
            font-size: 14px;
        }

        .nav-link:hover {
            color: var(--foreground);
        }

        .nav-button {
            border: 1px solid #52525b;
            border-radius: 8px;
            padding: 11px 20px;
            font-size: 14px;
            font-weight: 600;
            transition: background-color 180ms ease,
                        border-color 180ms ease;
        }

        .nav-button:hover {
            background: #27272a;
            border-color: #a1a1aa;
        }

        main {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 56px 24px;
        }

        .brand {
            text-align: center;
        }

        .wordmark {
            margin: 0;
        }

        .app-logo {
            display: block;
            width: clamp(180px, 50vw, 420px);
            max-width: 100%;
            height: auto;
            object-fit: contain;
            margin: 0 auto;
        }

        .accent {
            color: var(--accent);
        }

        .product {
            display: block;
            margin-top: 12px;
            font-size: clamp(30px, 6vw, 56px);
            line-height: 1.2;
            letter-spacing: -0.045em;
            font-weight: 600;
            color: var(--foreground);
        }

        .credit {
            margin: 30px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        .studio {
            font-weight: 700;
            color: var(--foreground);
            letter-spacing: -0.035em;
        }

        footer {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px 12px;
            border-top: 1px solid #27272a;
            color: var(--muted);
            font-size: 12px;
            text-align: center;
        }

        footer a:hover {
            color: var(--foreground);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition: none !important;
            }
        }
    </style>
</head>

<body>

    <header>
        <nav aria-label="{{ __('Account') }}">

            @auth
                @if (Route::has('dashboard'))
                    <a class="nav-button" href="{{ route('dashboard') }}">
                        Dashboard &rarr;
                    </a>
                @endif
            @else
                @if (Route::has('register'))
                    <a class="nav-link" href="{{ route('register') }}">
                        Register
                    </a>
                @endif

                @if (Route::has('login'))
                    <a class="nav-button" href="{{ route('login') }}">
                        Log in &rarr;
                    </a>
                @endif
            @endauth

        </nav>
    </header>

    <main>
        <div class="brand">

            <h1 class="wordmark">

                <img
                    src="{{ asset('images/app-logo.png') }}"
                    alt="PLÉ."
                    class="app-logo"
                >

                <span class="product">Tickets</span>

            </h1>

            <p class="credit">
                by
                <a class="studio" href="https://busylittlepixels.com/">
                    busy<span class="accent">little</span>pixels
                </a>
            </p>

        </div>
    </main>

    <footer>
        <span>
            &copy; {{ now()->year }} Busy Little Pixels.
            All rights reserved.
        </span>

        <a href="https://busylittlepixels.com/">
            busylittlepixels.com
        </a>
    </footer>

</body>
</html>