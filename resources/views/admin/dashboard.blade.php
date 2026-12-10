<x-admin-layout title="Room kuis" script="admin-dashboard">
    <main id="content" class="workspace" data-rooms data-endpoint="{{ route('ajax.admin.rooms.index') }}">
        <div class="workspace__head">
            <div>
                <h1>Room kuis</h1>
                <p>{{ $templates->count() }} template berisi {{ $templates->sum('questions_count') }} soal siap dipakai.</p>
            </div>
            <button class="button button--large" type="button" data-open-dialog="room-dialog"><x-icon name="plus" />Buat room</button>
        </div>
        <div class="toolbar">
            <div class="segments" role="group" aria-label="Saring status room">
                <button type="button" data-status="" aria-pressed="true">Semua ({{ $roomTotals->sum() }})</button>
                @foreach ($statuses as $status)
                    <button type="button" data-status="{{ $status->value }}" aria-pressed="false">{{ $status->label() }} ({{ $roomTotals[$status->value] ?? 0 }})</button>
                @endforeach
            </div>
            <div class="search">
                <x-icon name="search" />
                <label class="visually-hidden" for="room-search">Cari kode atau judul</label>
                <input class="input" id="room-search" type="search" placeholder="Cari kode atau judul" maxlength="100" data-search>
            </div>
        </div>
        <div class="ledger" data-ledger>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Sesi</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="is-number">Peserta</th>
                        <th scope="col">Dibuat</th>
                        <th scope="col"><span class="visually-hidden">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody data-rows></tbody>
            </table>
            <div class="empty-state" data-empty hidden><strong>Tidak ada room di sini</strong><span>Ubah saringan, atau buat room baru untuk sesi berikutnya.</span></div>
        </div>
        <nav class="pager" aria-label="Halaman daftar room" data-pager></nav>
    </main>

    <dialog class="dialog" id="room-dialog" data-opens-at-load="{{ $selectedTemplateId > 0 ? 'yes' : 'no' }}" closedby="closerequest" aria-labelledby="room-dialog-title">
        <form class="dialog__body" data-room-form data-endpoint="{{ route('ajax.admin.rooms.store') }}" novalidate>
            <div class="dialog__head">
                <h2 id="room-dialog-title">Buat room baru</h2>
                <button class="icon-button" type="button" data-close-dialog aria-label="Tutup"><x-icon name="cross" /></button>
            </div>
            <div class="field">
                <label for="room-title">Judul sesi</label>
                <input class="input" id="room-title" name="title" maxlength="80" placeholder="Contoh: Pelatihan FTTH batch 12" data-error="room-title-error" required autofocus>
                <p class="field-error" id="room-title-error"></p>
            </div>
            <div class="field">
                <label for="room-template">Template soal</label>
                <select class="input" id="room-template" name="template_id" data-error="room-template-error" data-placeholder="Pilih template" data-template required>
                    <option value=""></option>
                    @foreach ($templates as $template)
                        <option
                            value="{{ $template->id }}"
                            data-count="{{ $template->questions_count }}"
                            @selected($template->id === $selectedTemplateId || $templates->count() === 1)
                            @disabled($template->questions_count < $countLimits['minimum'])
                        >{{ $template->name }} ({{ $template->questions_count }} soal)</option>
                    @endforeach
                </select>
                <p class="field-error" id="room-template-error"></p>
                <p class="hint">Template butuh minimal {{ $countLimits['minimum'] }} soal. Atur isinya di <a href="{{ route('admin.templates.index') }}">Bank soal</a>.</p>
            </div>
            <div class="form-pair">
                <div class="field">
                    <label for="room-count">Jumlah soal</label>
                    <input
                        class="input"
                        id="room-count"
                        name="question_count"
                        type="number"
                        min="{{ $countLimits['minimum'] }}"
                        max="{{ $countLimits['maximum'] }}"
                        value="{{ $countLimits['default'] }}"
                        data-question-count
                        data-error="room-count-error"
                        required
                    >
                    <p class="field-error" id="room-count-error"></p>
                </div>
                <div class="field">
                    <label for="room-seconds">Waktu per soal</label>
                    <select class="input" id="room-seconds" name="seconds_per_question" data-error="room-seconds-error" data-placeholder="Pilih waktu" required>
                        <option value=""></option>
                        @foreach ($secondsChoices as $seconds)
                            <option value="{{ $seconds }}" @selected($seconds === $defaultSeconds)>{{ $seconds }} detik</option>
                        @endforeach
                    </select>
                    <p class="field-error" id="room-seconds-error"></p>
                </div>
            </div>
            <p class="field-error" role="alert" data-form-error></p>
            <div class="dialog__actions">
                <button class="button button--quiet" type="button" data-close-dialog>Batal</button>
                <button class="button" type="submit">Buat room</button>
            </div>
        </form>
    </dialog>
    <x-confirm-dialog />
</x-admin-layout>
