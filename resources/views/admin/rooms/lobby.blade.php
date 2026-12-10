<x-admin-layout :title="'Room '.$room->room_code" script="admin-lobby">
    <main id="content" class="stage host" data-host
        data-monitor-url="{{ route('ajax.admin.rooms.monitor', $room) }}"
        data-start-url="{{ route('ajax.admin.rooms.start', $room) }}">
        <div class="host__invite">
            <p class="stage__room">{{ $room->title }}: {{ $room->question_count }} soal, {{ $room->seconds_per_question }} detik per soal. {{ $room->creatorLabel() }}</p>
            <h1 class="visually-hidden">Kode room {{ $room->room_code }}</h1>
            <p class="host__code" aria-hidden="true">{{ $room->room_code }}</p>
            <div class="host__join">
                <div class="host__qr" role="img" aria-label="Kode QR untuk gabung ke room">{{ $qrCode }}</div>
                <div>
                    <p class="stage__lead">Pindai QR, atau buka alamat ini lalu ketik kodenya:</p>
                    <p class="host__address">{{ preg_replace('#^https?://#', '', route('home')) }}</p>
                    <button class="text-link" type="button" data-copy="{{ $joinUrl }}"><x-icon name="copy" />Salin tautan gabung</button>
                </div>
            </div>
            <div class="host__actions">
                <button class="button button--light button--large" type="button" data-start disabled>Mulai kuis</button>
                <button class="text-link" type="button" data-fullscreen><x-icon name="expand" />Layar penuh</button>
            </div>
        </div>
        <section class="roster" aria-label="Peserta">
            <p class="roster__count" role="status" data-roster-count>Memuat peserta</p>
            <ul class="roster__list" data-roster></ul>
        </section>
        <x-strands class="stage__strands" />
    </main>
</x-admin-layout>
