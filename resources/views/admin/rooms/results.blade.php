<x-admin-layout :title="'Hasil room '.$room->room_code" script="admin-results">
    <main id="content" data-results data-monitor-url="{{ route('ajax.admin.rooms.monitor', $room) }}">
        <section class="stage podium-stage">
            <div>
                <p class="stage__room">Room {{ $room->room_code }}, selesai {{ $room->finished_at?->translatedFormat('j F Y, H.i') }}. {{ $room->creatorLabel() }}</p>
                <h1>{{ $room->title }}</h1>
            </div>
            <ol class="podium" data-podium></ol>
        </section>
        <div class="workspace">
            <div class="workspace__head">
                <dl class="live-summary">
                    <div><dt>Peserta</dt><dd data-players>0</dd></div>
                    <div><dt>Jawaban masuk</dt><dd data-answered>0</dd></div>
                    <div><dt>Akurasi</dt><dd data-accuracy>0%</dd></div>
                </dl>
                <a class="button button--quiet" href="{{ route('admin.rooms.export', $room) }}" download><x-icon name="download" />Unduh CSV</a>
            </div>
            <div class="live-grid live-grid--results">
                <section aria-labelledby="standings-title">
                    <h2 id="standings-title">Semua peserta</h2>
                    <ol class="standings" data-standings></ol>
                </section>
                <section aria-labelledby="analysis-title">
                    <h2 id="analysis-title">Analisis soal, mulai dari yang tersulit</h2>
                    <ol class="analysis" data-analysis></ol>
                </section>
            </div>
        </div>
    </main>
</x-admin-layout>
