@props(['title', 'stylesheet'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title }}</title>
    <script src="{{ asset('js/theme.js') }}"></script>
    {{-- Sem defer: precisa registrar os listeners antes das imagens começarem a carregar. --}}
    <script src="{{ asset('js/media.js') }}"></script>
    {{-- Roboto hospedada localmente (variável, subconjunto latin): ver docs/desempenho/relatorio-dependencias.md --}}
    <link rel="preload" href="{{ asset('fonts/roboto-latin-v51.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face {
            font-family: 'Roboto';
            font-style: normal;
            font-weight: 100 900;
            font-stretch: 100%;
            font-display: swap;
            src: url('{{ asset('fonts/roboto-latin-v51.woff2') }}') format('woff2');
            unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset($stylesheet) }}">
    <link rel="stylesheet" href="{{ asset('css/media.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/a11y.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interactions.css') }}">
    <script src="{{ asset('js/interactions.js') }}" defer></script>
    @stack('scripts')
</head>

<body>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    {{ $slot }}
    <x-toast />
</body>

</html>
