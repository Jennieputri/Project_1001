<x-admin-layout :title="$template->name" script="admin-questions">
    <main id="content" class="workspace" data-questions data-endpoint="{{ route('ajax.admin.questions.index', $template) }}" data-question-url="{{ url('/ajax/admin/questions') }}">
        <div class="workspace__head">
            <div>
                <a class="text-link" href="{{ route('admin.templates.index') }}"><x-icon name="previous" />Semua template</a>
                <h1>{{ $template->name }}</h1>
                <p>{{ $template->creatorLabel() }}</p>
                <p role="status" data-total>Memuat soal</p>
            </div>
            <div class="workspace__actions">
                <a class="button button--quiet button--large" href="{{ route('admin.dashboard', ['template' => $template->id]) }}">Pakai di room</a>
                <button class="button button--large" type="button" data-create><x-icon name="plus" />Tambah soal</button>
            </div>
        </div>
        <div class="toolbar">
            <div class="search">
                <x-icon name="search" />
                <label class="visually-hidden" for="question-search">Cari pertanyaan</label>
                <input class="input" id="question-search" type="search" placeholder="Cari pertanyaan" maxlength="100" data-search>
            </div>
        </div>
        <ul class="question-list" data-rows></ul>
        <div class="empty-state" data-empty hidden><strong>Belum ada soal di sini</strong><span>Tambahkan soal ke template ini, atau coba kata pencarian lain.</span></div>
        <nav class="pager" aria-label="Halaman bank soal" data-pager></nav>
    </main>

    <dialog class="dialog" id="question-dialog" closedby="closerequest" aria-labelledby="question-dialog-title">
        <form class="dialog__body" data-question-form novalidate>
            <div class="dialog__head">
                <h2 id="question-dialog-title" data-dialog-title>Tambah soal</h2>
                <button class="icon-button" type="button" data-close-dialog aria-label="Tutup"><x-icon name="cross" /></button>
            </div>
            <div class="field">
                <label for="question-text">Pertanyaan</label>
                <textarea class="input" id="question-text" name="question" maxlength="500" data-error="question-text-error" required autofocus></textarea>
                <p class="field-error" id="question-text-error"></p>
            </div>
            <fieldset class="option-editor">
                <legend class="visually-hidden">Pilihan jawaban dan kunci</legend>
                @foreach ($letters as $letter)
                    @php($field = 'option_'.strtolower($letter))
                    <div class="option-editor__row">
                        <span class="port" data-core="{{ $letter }}" aria-hidden="true">{{ $letter }}</span>
                        <input class="input" name="{{ $field }}" maxlength="200" aria-label="Pilihan {{ $letter }}" data-error="{{ $field }}-error" required>
                        <label class="option-editor__key"><input type="radio" name="correct_option" value="{{ $letter }}" aria-label="Pilihan {{ $letter }} adalah kunci jawaban">Kunci</label>
                        <p class="field-error" id="{{ $field }}-error"></p>
                    </div>
                @endforeach
                <p class="field-error" id="correct_option-error"></p>
            </fieldset>
            <div class="field">
                <label for="question-explanation">Penjelasan jawaban (opsional)</label>
                <textarea class="input" id="question-explanation" name="explanation" maxlength="500" data-error="explanation-error"></textarea>
                <p class="field-error" id="explanation-error"></p>
                <p class="hint">Tampil ke peserta setelah mereka menjawab.</p>
            </div>
            <p class="field-error" role="alert" data-form-error></p>
            <div class="dialog__actions">
                <button class="button button--quiet" type="button" data-close-dialog>Batal</button>
                <button class="button" type="submit">Simpan soal</button>
            </div>
        </form>
    </dialog>
    <x-confirm-dialog />
</x-admin-layout>
