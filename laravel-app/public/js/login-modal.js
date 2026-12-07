
document.addEventListener('DOMContentLoaded', function () {

    // =========================================
    // 1. MENGAMBIL ELEMEN HTML
    // =========================================

    const openButton = document.getElementById('open-login-modal');
    const closeButton = document.getElementById('close-login-modal');
    const loginModal = document.getElementById('login-modal');

    const nameInput = document.getElementById('participant-name');
    const codeInput = document.getElementById('game-code');
    const loginForm = document.getElementById('participant-login-form');

    const errorMessage = document.getElementById('login-error');
    const adminOpen = document.getElementById('open-admin-modal');
    const adminModal = document.getElementById('admin-modal');
    const adminClose = document.getElementById('close-admin-modal');
    const adminForm = document.getElementById('admin-code-form');
    const adminCode = document.getElementById('admin-code');
    const adminError = document.getElementById('admin-error');


    // =========================================
    // 2. MEMBUKA POPUP LOGIN
    // =========================================

    if (openButton && loginModal) {

        openButton.addEventListener('click', function (event) {

            event.preventDefault();

            loginModal.classList.add('active');
            loginModal.setAttribute('aria-hidden', 'false');

            if (errorMessage) {
                errorMessage.textContent = '';
                errorMessage.classList.remove('show');
                errorMessage.classList.remove('success');
            }

            if (nameInput) {
                nameInput.focus();
            }

        });

    }

    function showAdminError(message) {
        if (adminError) {
            adminError.textContent = message;
            adminError.classList.add('show');
            adminError.classList.remove('success');
        }
    }

    if (adminOpen && adminModal) {
        adminOpen.addEventListener('click', function (event) {
            event.preventDefault();
            adminModal.classList.add('active');
            adminModal.setAttribute('aria-hidden', 'false');
            if (adminError) {
                adminError.textContent = '';
                adminError.classList.remove('show', 'success');
            }
            if (adminCode) adminCode.focus();
        });
    }

    function closeAdminModal() {
        if (!adminModal) return;
        adminModal.classList.remove('active');
        adminModal.setAttribute('aria-hidden', 'true');
    }

    if (adminClose) adminClose.addEventListener('click', closeAdminModal);
    if (adminModal) {
        adminModal.addEventListener('click', function (event) {
            if (event.target === adminModal) closeAdminModal();
        });
    }
    if (adminForm) {
        adminForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (adminError) adminError.classList.remove('show');
            try {
                const response = await fetch('admin/code-login.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({admin_code: adminCode.value.trim()})
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    showAdminError(result.message || 'Kode Admin salah.');
                    return;
                }
                window.location.href = result.redirect;
            } catch (error) {
                showAdminError('Tidak dapat menghubungi server. Coba lagi.');
            }
        });
    }


    // =========================================
    // 3. FUNGSI MENAMPILKAN PESAN
    // =========================================

    function showError(message) {

        if (errorMessage) {

            errorMessage.textContent = message;
            errorMessage.classList.add('show');

        } else {

            alert(message);

        }

    }


    // =========================================
    // 4. FUNGSI MENGHAPUS PESAN
    // =========================================

    function clearError() {

        if (errorMessage) {

            errorMessage.textContent = '';
            errorMessage.classList.remove('show');
            errorMessage.classList.remove('success');

        }

    }


    // =========================================
    // 5. FUNGSI MENUTUP POPUP
    // =========================================

    function closeModal() {

        if (!loginModal) return;

        loginModal.classList.remove('active');
        loginModal.setAttribute('aria-hidden', 'true');

    }


    if (closeButton) {
        closeButton.addEventListener('click', closeModal);
    }


    // =========================================
    // 6. KLIK DI LUAR POPUP
    // =========================================

    if (loginModal) {

        loginModal.addEventListener('click', function (event) {

            if (event.target === loginModal) {
                closeModal();
            }

        });

    }


    // =========================================
    // 7. TOMBOL ESCAPE
    // =========================================

    document.addEventListener('keydown', function (event) {

        if (
            event.key === 'Escape' &&
            loginModal &&
            loginModal.classList.contains('active')
        ) {

            closeModal();

        }

    });


    // =========================================
    // 8. MENGHAPUS PESAN SAAT INPUT DIUBAH
    // =========================================

    if (nameInput) {
        nameInput.addEventListener('input', clearError);
    }

    if (codeInput) {
        codeInput.addEventListener('input', clearError);
    }


    // =========================================
    // 9. PROSES LOGIN PESERTA
    // =========================================

    if (loginForm) {

        loginForm.addEventListener('submit', async function (event) {

            event.preventDefault();

            clearError();

            const nama = nameInput.value.trim();
            const kode = codeInput.value.trim();

            // VALIDASI INPUT KOSONG

            if (!nama || !kode) {

                showError('Nama lengkap dan kode game wajib diisi!');
                return;

            }

            const joinButton = loginForm.querySelector('button[type="submit"]');
            joinButton.disabled = true;
            joinButton.textContent = 'MEMERIKSA KODE...';
            try {
                const response = await fetch('api/participant-login.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({participant_name: nama, game_code: kode})
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    showError(result.message || 'Kode game salah. Periksa kembali kode yang dimasukkan.');
                    return;
                }
                window.location.href = result.redirect;
            } catch (error) {
                showError('Tidak dapat menghubungi server. Pastikan server berjalan dan coba lagi.');
            } finally {
                joinButton.disabled = false;
                joinButton.textContent = 'JOIN';
            }

        });

    }

});
