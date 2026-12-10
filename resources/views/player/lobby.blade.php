<x-layout title="Menunggu kuis dimulai" script="lobby">
    <header class="site-header">
        <x-logo :href="route('player.lobby')" />
        <form method="post" action="{{ route('player.leave') }}">
            @csrf
            <button class="text-link" type="submit">Keluar room</button>
        </form>
    </header>
    <main id="content" class="stage lobby" data-lobby data-endpoint="{{ route('ajax.lobby') }}" data-play-url="{{ route('player.play') }}" data-self="{{ $player->participant_name }}">
        <div class="lobby__intro">
            <p class="stage__room">{{ $room->title }}, room {{ $room->room_code }}</p>
            <h1>{{ $player->participant_name }}, kamu sudah tersambung.</h1>
            <p class="stage__lead">Kuis terbuka otomatis begitu pemandu menekan mulai. Biarkan halaman ini tetap terbuka.</p>
        </div>
        <div class="lobby__facts">
            <div><x-icon name="list" />{{ $room->question_count }} soal</div>
            <div><x-icon name="clock" />{{ $room->seconds_per_question }} detik per soal</div>
            <div><x-icon name="streak" />Jawaban cepat dan beruntun dapat poin ekstra</div>
        </div>
        <section class="roster" aria-label="Peserta">
            <p class="roster__count" role="status" data-roster-count>Memuat peserta</p>
            <ul class="roster__list" data-roster></ul>
        </section>
        <x-strands class="stage__strands" />
    </main>
</x-layout>
