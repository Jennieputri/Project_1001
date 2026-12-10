<x-admin-layout title="Bank soal" script="admin-templates">
    <main id="content" class="workspace" data-templates data-endpoint="{{ route('ajax.admin.templates.index') }}">
        <div class="workspace__head">
            <div>
                <h1>Bank soal</h1>
                <p>Satu template berisi satu set soal. Pakai template yang sama di room mana pun.</p>
            </div>
            <button class="button button--large" type="button" data-create><x-icon name="plus" />Buat template</button>
        </div>
        <div class="toolbar">
            <p role="status" data-total>Memuat template</p>
            <div class="search">
                <x-icon name="search" />
                <label class="visually-hidden" for="template-search">Cari template</label>
                <input class="input" id="template-search" type="search" placeholder="Cari template" maxlength="100" data-search>
            </div>
        </div>
        <ul class="template-list" data-rows></ul>
        <div class="empty-state" data-empty hidden><strong>Belum ada template di sini</strong><span>Coba kata lain, atau buat template baru lalu isi soalnya.</span></div>
        <nav class="pager" aria-label="Halaman template" data-pager></nav>
    </main>

    <dialog class="dialog" id="template-dialog" closedby="closerequest" aria-labelledby="template-dialog-title">
        <form class="dialog__body" data-template-form novalidate>
            <div class="dialog__head">
                <h2 id="template-dialog-title" data-dialog-title>Buat template</h2>
                <button class="icon-button" type="button" data-close-dialog aria-label="Tutup"><x-icon name="cross" /></button>
            </div>
            <div class="field">
                <label for="template-name">Nama template</label>
                <input class="input" id="template-name" name="name" maxlength="80" placeholder="Contoh: Penyambungan FTTH" data-error="template-name-error" required autofocus>
                <p class="field-error" id="template-name-error"></p>
            </div>
            <p class="field-error" role="alert" data-form-error></p>
            <div class="dialog__actions">
                <button class="button button--quiet" type="button" data-close-dialog>Batal</button>
                <button class="button" type="submit" data-save>Buat dan isi soal</button>
            </div>
        </form>
    </dialog>
    <x-confirm-dialog />
</x-admin-layout>
