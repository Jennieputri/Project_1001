@props(['code', 'title'])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Project 1001</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite('resources/css/app.css')
</head>
<body>
    <main class="error-page">
        <p class="error-page__code" aria-hidden="true">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $slot }}</p>
        <a class="button button--light button--large" href="{{ url('/') }}">Ke halaman utama</a>
    </main>
</body>
</html>
