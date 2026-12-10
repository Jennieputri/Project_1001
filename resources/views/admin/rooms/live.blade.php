<x-admin-layout :title="'Pantau room '.$room->room_code" script="admin-live">
    <main id="content" class="workspace" data-live
        data-monitor-url="{{ route('ajax.admin.rooms.monitor', $room) }}"
        data-finish-url="{{ route('ajax.admin.rooms.finish', $room) }}">
        <div class="workspace__head">
            <div>
                <span class="status status--started">{{ $room->status->label() }}</span>
                <h1>{{ $room->title }}</h1>
                <p>Room {{ $room->room_code }}, mulai pukul {{ $room->started_at->format('H.i') }}. {{ $room->creatorLabel() }}</p>
            </div>
            <button class="button button--dark button--large" type="button" data-finish>Akhiri kuis</button>
        </div>
        <dl class="live-summary">
            <div><dt>Peserta selesai</dt><dd data-finished>0</dd></div>
            <div><dt>Jawaban masuk</dt><dd data-answered>0</dd></div>
            <div><dt>Akurasi</dt><dd data-accuracy>0%</dd></div>
        </dl>
        <div class="live-grid">
            <section aria-labelledby="standings-title">
                <h2 id="standings-title">Peringkat</h2>
                <ol class="standings" data-standings></ol>
            </section>
            <section aria-labelledby="question-progress-title">
                <h2 id="question-progress-title">Soal paling sulit</h2>
                <ol class="analysis" data-hardest></ol>
            </section>
        </div>
    </main>
    <x-confirm-dialog />
</x-admin-layout>
