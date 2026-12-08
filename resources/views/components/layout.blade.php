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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset($stylesheet) }}">
    <link rel="stylesheet" href="{{ asset('css/media.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>

<body>
    {{ $slot }}
</body>

</html>
