<x-layout title="Kuis berlangsung" script="play">
    <main id="content" class="play" data-play
        data-question-url="{{ route('ajax.question') }}"
        data-answer-url="{{ route('ajax.answer') }}"
        data-result-url="{{ route('player.result') }}"
        data-lobby-url="{{ route('player.lobby') }}">
        <header class="play-bar">
            <p class="play-bar__position" data-position>{{ $room->title }}</p>
            <ol class="splices" aria-hidden="true" data-splices></ol>
            <div class="play-bar__score">
                <span class="play-bar__streak" data-streak-box hidden><x-icon name="streak" /><span class="visually-hidden">Jawaban benar beruntun</span><span data-streak>0</span></span>
                <span><span data-points>{{ $player->points }}</span> poin</span>
                <button class="icon-button" type="button" data-sound-toggle aria-pressed="false" aria-label="Suara dan musik"><x-icon name="mute" /></button>
            </div>
        </header>
        <div class="timer" data-timer aria-hidden="true"><div class="timer__light" data-timer-light></div></div>
        <div class="play-body" data-play-body>
            <p class="play-loading" data-loading>Menyiapkan soal</p>
            <div class="play-question" data-question-box hidden>
                <h1 tabindex="-1" data-question></h1>
                <p class="play-seconds"><span class="visually-hidden">Sisa detik </span><span data-seconds></span></p>
            </div>
            <div class="options" role="group" aria-label="Pilihan jawaban" data-options hidden>
                @foreach (['A', 'B', 'C', 'D'] as $core)
                    <button class="option" type="button" data-core="{{ $core }}">
                        <span class="port">{{ $core }}</span>
                        <span data-option-text></span>
                        <x-icon name="check" />
                    </button>
                @endforeach
            </div>
        </div>
        <section class="verdict" data-verdict aria-label="Hasil jawaban" hidden>
            <div role="status">
                <p class="verdict__title" data-verdict-title></p>
                <p class="verdict__detail" data-verdict-detail></p>
            </div>
            <div class="verdict__numbers">
                <p><strong data-verdict-points></strong>poin</p>
                <p><strong data-verdict-rank></strong>peringkat</p>
            </div>
            <button class="button button--light button--large" type="button" data-next>Soal berikutnya</button>
        </section>
        <p class="visually-hidden" role="status" data-time-notice></p>
    </main>
</x-layout>
