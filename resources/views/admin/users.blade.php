<x-admin-layout title="Kelola user" script="admin-users">
    <main id="content" class="workspace" data-users data-endpoint="{{ route('ajax.admin.users.index') }}">
        <div class="workspace__head">
            <div>
                <h1>Kelola user</h1>
                <p>Admin membuka semua menu. Editor mengurus room, bank soal, dan hasil belajar.</p>
            </div>
            <button class="button button--large" type="button" data-create><x-icon name="plus" />Tambah user</button>
        </div>
        <div class="toolbar">
            <p role="status" data-total>Memuat user</p>
            <div class="search">
                <x-icon name="search" />
                <label class="visually-hidden" for="user-search">Cari user</label>
                <input class="input" id="user-search" type="search" placeholder="Cari nama atau username" maxlength="100" data-search>
            </div>
        </div>
        <ul class="user-list" data-rows></ul>
        <div class="empty-state" data-empty hidden><strong>Tidak ada user yang cocok</strong><span>Coba nama atau username lain.</span></div>
        <nav class="pager" aria-label="Halaman user" data-pager></nav>
    </main>

    <dialog class="dialog" id="user-dialog" closedby="closerequest" aria-labelledby="user-dialog-title">
        <form class="dialog__body" data-user-form novalidate>
            <div class="dialog__head">
                <h2 id="user-dialog-title" data-dialog-title>Tambah user</h2>
                <button class="icon-button" type="button" data-close-dialog aria-label="Tutup"><x-icon name="cross" /></button>
            </div>
            <div class="field">
                <label for="user-name">Nama lengkap</label>
                <input class="input" id="user-name" name="name" maxlength="100" autocomplete="off" required>
                <p class="field-error" id="name-error"></p>
            </div>
            <div class="field">
                <label for="user-username">Username</label>
                <input class="input" id="user-username" name="username" maxlength="50" placeholder="Contoh: NIK 231712603" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" required data-username>
                <p class="hint" data-username-hint>Dipakai untuk masuk dan tidak bisa diganti setelah dibuat.</p>
                <p class="field-error" id="username-error"></p>
            </div>
            <fieldset class="role-picker">
                <legend>Peran</legend>
                @foreach ($roles as $role)
                    <label class="role-picker__option">
                        <input type="radio" name="role" value="{{ $role->value }}" @checked($loop->last) data-error="role-error">
                        <strong>{{ $role->label() }}</strong>
                        <span>{{ $role->description() }}</span>
                    </label>
                @endforeach
                <p class="field-error" id="role-error"></p>
            </fieldset>
            <div class="field">
                <label for="user-password" data-password-label>Password</label>
                <div class="password-field">
                    <input class="input" id="user-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" data-error="password-error" required>
                    <button class="text-link" type="button" aria-controls="user-password" aria-pressed="false" data-reveal-password>Lihat</button>
                </div>
                <p class="hint" data-password-hint>Minimal 12 karakter.</p>
                <p class="field-error" id="password-error"></p>
            </div>
            <p class="field-error" role="alert" data-form-error></p>
            <div class="dialog__actions">
                <button class="button button--quiet" type="button" data-close-dialog>Batal</button>
                <button class="button" type="submit" data-save>Buat user</button>
            </div>
        </form>
    </dialog>
    <x-confirm-dialog />
</x-admin-layout>
