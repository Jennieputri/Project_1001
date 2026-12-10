# Project 1001

Kuis langsung serat optik untuk PT Telkom Akses. Admin membuat room, peserta bergabung dengan kode enam angka, server mengatur waktu dan nilai.

## Menjalankan

```bash
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan admin:save instruktur --name="Instruktur"
php artisan serve
```

Isi `DB_USERNAME` dan `DB_PASSWORD` di `.env` sebelum migrasi. Untuk HTTP lokal, set `SECURITY_FORCE_HTTPS=false` dan `SESSION_SECURE_COOKIE=false`.

`admin:save {username}` membuat admin baru atau mengganti password admin lama. Password diminta lewat prompt, minimal 12 karakter.

## Alur kode

| Bagian | Tempat |
| --- | --- |
| Siklus room (buat, mulai, selesai) | `app/Services/RoomService.php` |
| Template soal (satu set soal untuk banyak room) | `app/Http/Controllers/Admin/QuestionTemplateController.php` |
| Daftar room terbuka di halaman gabung | `app/Services/OpenRooms.php` |
| Soal, batas waktu, jawaban | `app/Services/PlayService.php` |
| Rumus poin | `app/Services/PointCalculator.php` |
| Peringkat dan analisis soal | `app/Services/RoomReport.php` |
| Warna, huruf, jarak | `resources/css/tokens.css` |
| Skrip per halaman | `resources/js/pages` |

## Keamanan

| Nama | Fungsi |
| --- | --- |
| `SecureHeaders` | CSP dengan nonce dan header keamanan |
| `EnforceSessionIntegrity` | Ikatan sesi ke browser dan umur maksimum 24 jam |
| `data.guard` | Token halaman, asal permintaan, dan header AJAX untuk semua rute `/ajax` |
| `player` | Mengenali peserta dari token sesi |

- Pembatas laju: `data` dan `export` per akun, `join` dan `open-rooms` per IP. Angkanya di `config/security.php`.
- Kunci login: `login:{hash username}` di cache, dikelola `LoginThrottle`.
- Pembuat template, soal, dan room dicatat otomatis dari admin yang sedang masuk lewat `app/Support/RecordsCreator.php`.
- Setiap `<select>` memakai select2 lewat `resources/js/lib/select.js`.
- Pita saat benar dan kabel putus saat salah ada di `resources/js/lib/answer-effects.js`. Musik dan efek suara dibuat langsung oleh browser di `resources/js/lib/sound.js`, tanpa file audio.
- Setiap kolom tanggal memakai air-datepicker lewat `resources/js/lib/date-range.js`.
- Halaman **Hasil belajar** (`/admin/report`) dihitung oleh `app/Services/LearningReport.php`, hanya dari room selesai yang punya peserta. Batas periode dan jumlah soal tersulit diatur di `config/quiz.php` bagian `report`.
- Daftar room terbuka: cache `open-rooms`, 3 detik. Isinya kode, judul, dan jumlah pemain, tanpa nama peserta.
- Pengenal bisnis: `username` untuk admin, `room_code` untuk room. `id` tidak dipakai di log atau URL room.
- Log: `storage/logs/security-*.log` untuk insiden, `storage/logs/audit-*.log` untuk ekspor.
- Di belakang proxy, isi `TRUSTED_PROXIES` atau `SECURITY_TRUST_CLOUDFLARE`.

## Tes

```bash
php artisan test --compact
```
