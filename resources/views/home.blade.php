<x-layout title="Gabung kuis serat optik" script="home">
    <main id="content">
        <section class="home-hero">
            <div class="home-hero__join">
                <header class="home-bar">
                    <x-logo :href="route('home')" />
                    <a class="text-link" href="{{ route('admin.dashboard') }}">Masuk admin</a>
                </header>
                <form class="join-form" data-join-form data-endpoint="{{ route('ajax.join') }}" novalidate>
                    <div class="join-form__intro">
                        <h1>Gabung ke room</h1>
                        <p>Ketik kode dari pemandu atau pilih room yang terbuka.</p>
                    </div>
                    <div class="field">
                        <label for="room-code">Kode room</label>
                        <input
                            class="input input--code"
                            id="room-code"
                            name="code"
                            inputmode="numeric"
                            autocomplete="off"
                            maxlength="7"
                            placeholder="••••••"
                            value="{{ $prefilledCode }}"
                            data-error="room-code-error"
                            required
                        >
                        <p class="field-error" id="room-code-error"></p>
                    </div>
                    <div class="field">
                        <label for="player-name">Nama lengkap</label>
                        <input class="input" id="player-name" name="name" autocomplete="name" maxlength="60" data-error="player-name-error" required>
                        <p class="field-error" id="player-name-error"></p>
                    </div>
                    <button class="button button--large" type="submit">Gabung sekarang</button>
                    <a class="text-link join-form__rooms" href="#open-rooms" data-open-link hidden></a>
                </form>
            </div>
            <canvas class="home-hero__reel" data-reel aria-hidden="true"></canvas>
        </section>

        <section class="open-rooms" id="open-rooms" aria-labelledby="open-rooms-title" data-open-rooms data-endpoint="{{ route('ajax.open-rooms') }}">
            <div class="open-rooms__head">
                <h2 id="open-rooms-title">Menunggu pemain</h2>
                <p role="status" data-open-total>Memuat room</p>
            </div>
            <ol class="board" data-board></ol>
            <p class="open-rooms__empty" data-open-empty hidden>Belum ada room terbuka. Room baru muncul di sini begitu pemandu membukanya.</p>
        </section>

        <section class="sample" aria-labelledby="sample-title">
            <div class="sample__intro">
                <h2 id="sample-title">Coba satu soal dulu</h2>
                <p>Warna pilihan diambil dari warna core di dalam kabel serat. Di kuis, kamu juga bisa menekan tombol A sampai D di keyboard.</p>
                <ul class="core-legend">
                    <li><span class="port" data-core="A">A</span>Biru</li>
                    <li><span class="port" data-core="B">B</span>Oranye</li>
                    <li><span class="port" data-core="C">C</span>Hijau</li>
                    <li><span class="port" data-core="D">D</span>Kuning</li>
                </ul>
            </div>
            <div class="sample__question" data-sample data-answer="B">
                <h3>Berapa panjang gelombang downstream pada GPON?</h3>
                <div class="options">
                    @foreach (['A' => '1310 nm', 'B' => '1490 nm', 'C' => '1550 nm', 'D' => '850 nm'] as $core => $text)
                        <button class="option" type="button" data-core="{{ $core }}">
                            <span class="port" aria-hidden="true">{{ $core }}</span>
                            <span>{{ $text }}</span>
                            <x-icon name="check" />
                        </button>
                    @endforeach
                </div>
                <p class="sample__feedback" role="status" data-sample-feedback></p>
            </div>
        </section>

        <section class="about" aria-labelledby="about-title">
            <h2 id="about-title">PT Telkom Akses</h2>
            <p>PT Telkom Akses bergerak dalam pembangunan, pengelolaan, dan pemeliharaan infrastruktur jaringan akses telekomunikasi. Project 1001 adalah ruang belajar teknologi serat optik untuk tim di lapangan dan di kantor.</p>
        </section>
    </main>

    <footer class="site-footer">
        <p>Project 1001, PT Telkom Akses {{ now()->year }}</p>
    </footer>
</x-layout>
