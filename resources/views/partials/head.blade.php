<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    @php
        $localisableTitles = [
            'Profile settings',
            'Security settings',
            'Appearance settings',
            'Language settings',
        ];

        $pageTitle = $title ?? null;

        if (is_string($pageTitle) && in_array($pageTitle, $localisableTitles, true)) {
            $pageTitle = __($pageTitle);
        }
    @endphp

    {{ filled($pageTitle) ? $pageTitle.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link
    rel="icon"
    type="image/webp"
    href="{{ asset('/ple-app-icon.webp') }}"
>
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
