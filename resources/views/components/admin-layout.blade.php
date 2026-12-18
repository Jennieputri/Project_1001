@props(['title', 'script'])
<x-layout :$title :$script>
    <header class="site-header admin-header">
        <x-logo :href="route('admin.dashboard')" />
        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard', 'admin.rooms.*')) aria-current="page" @endif>Room kuis</a>
            <a href="{{ route('admin.templates.index') }}" @if (request()->routeIs('admin.templates.*')) aria-current="page" @endif>Bank soal</a>
            <a href="{{ route('admin.report') }}" @if (request()->routeIs('admin.report')) aria-current="page" @endif>Hasil belajar</a>
            @can('manage-users')
                <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>Kelola user</a>
            @endcan
        </nav>
        <div class="admin-account">
            <span>{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="text-link" type="submit">Keluar</button>
            </form>
        </div>
    </header>
    {{ $slot }}
</x-layout>
