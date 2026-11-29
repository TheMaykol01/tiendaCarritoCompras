<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $titulo ?? config('app.name', 'CodeTechMarket') }}</title>

@vite(['resources/css/app.css', 'resources/js/main.js'])
@fluxAppearance
