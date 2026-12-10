<x-layout title="Masuk admin" script="admin-login">
    <main id="content" class="login">
        <div class="login__brand">
            <x-strands />
            <p>Pandu kuis. Pantau hasilnya langsung.</p>
        </div>
        <div class="login__form">
            <img src="{{ asset('assets/images/logo-telkomakses.png') }}" width="657" height="245" alt="Telkom Akses">
            <h1>Masuk admin</h1>
            <form method="post" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <input
                        class="input"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        maxlength="50"
                        data-error="username-error"
                        @error('username') aria-invalid="true" aria-describedby="username-error" @enderror
                        required
                        autofocus
                    >
                    <p class="field-error" id="username-error" role="alert">@error('username'){{ $message }}@enderror</p>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
                    <p class="field-error">@error('password'){{ $message }}@enderror</p>
                </div>
                <button class="button button--large" type="submit">Masuk</button>
            </form>
            <a class="text-link" href="{{ route('home') }}">Kembali ke halaman peserta</a>
        </div>
    </main>
</x-layout>
