@props(['title', 'script'])
@inject('pageToken', 'App\Support\PageToken')
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#de0f19">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="page-token" content="{{ $pageToken->issue(session()->driver()) }}">
    <title>{{ $title }} | Project 1001</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', "resources/js/pages/{$script}.js"])
</head>
<body {{ $attributes }}>
    <a class="skip-link" href="#content">Langsung ke isi</a>
    <x-icon-sprite />
    {{ $slot }}
    <div class="toast-stack" role="status" aria-live="polite" data-toasts></div>
</body>
</html>
