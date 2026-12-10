<x-admin-layout title="Hasil belajar" script="admin-report">
    <main id="content" class="workspace" data-report data-endpoint="{{ route('ajax.admin.report') }}" aria-busy="true">
        <div class="workspace__head">
            <div>
                <h1>Hasil belajar</h1>
                <p>Penggunaan kuis dan capaian peserta, dihitung dari sesi yang sudah selesai.</p>
            </div>
        </div>
        <div class="report-filters">
            <div class="segments" role="group" aria-label="Pilih periode cepat">
                <button type="button" data-days="30" aria-pressed="false">30 hari</button>
                <button type="button" data-days="90" aria-pressed="true">90 hari</button>
                <button type="button" data-days="365" aria-pressed="false">12 bulan</button>
            </div>
            <div class="field report-filters__period">
                <label for="report-period">Periode</label>
                <div class="date-field">
                    <input class="input" id="report-period" type="text" autocomplete="off" readonly data-period>
                    <x-icon name="calendar" />
                </div>
            </div>
            <div class="field report-filters__template">
                <label for="report-template">Template soal</label>
                <select class="input" id="report-template" data-placeholder="Semua template" data-template>
                    <option value=""></option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <dl class="report-summary">
            <div class="report-summary__score"><dt>Nilai rata-rata peserta</dt><dd data-total="average_score">0</dd></div>
            <div class="report-summary__players"><dt>Peserta</dt><dd data-total="participants">0</dd></div>
            <div class="report-summary__sessions"><dt>Sesi selesai</dt><dd data-total="sessions">0</dd></div>
            <div class="report-summary__answers"><dt>Soal dijawab</dt><dd data-total="answers">0</dd></div>
        </dl>

        <div class="empty-state" data-empty hidden>
            <strong>Belum ada sesi selesai di periode ini</strong>
            <span>Grafik terisi sendiri setelah satu kuis dijalankan sampai selesai. Coba periode lain, atau buka room dan mulai kuisnya.</span>
            <a class="button" href="{{ route('admin.dashboard') }}">Buka room kuis</a>
        </div>

        <div class="report-grid" data-charts hidden>
            <section class="report-chart" aria-labelledby="usage-title">
                <h2 id="usage-title">Peserta <span data-unit></span></h2>
                <p>Jumlah orang yang ikut kuis sampai sesi selesai.</p>
                <div class="chart" data-chart="usage"></div>
            </section>
            <section class="report-chart" aria-labelledby="score-title">
                <h2 id="score-title">Nilai rata-rata <span data-unit></span></h2>
                <p data-score-change></p>
                <div class="chart" data-chart="score"></div>
            </section>
            <section class="report-chart" aria-labelledby="range-title">
                <h2 id="range-title">Sebaran nilai peserta</h2>
                <p>Jumlah peserta di tiap rentang nilai, skala 0 sampai 100.</p>
                <div class="chart" data-chart="ranges"></div>
            </section>
            <section class="report-chart" aria-labelledby="hardest-title">
                <h2 id="hardest-title">Soal yang paling sering salah</h2>
                <p>Persentase jawaban benar, mulai dari yang terendah. Materi ini perlu diulang.</p>
                <ol class="meters" data-hardest></ol>
            </section>
            <details class="report-table">
                <summary>Lihat angka tren dalam tabel</summary>
                <div class="report-table__scroll">
                    <table>
                        <thead><tr><th scope="col">Periode</th><th scope="col">Sesi</th><th scope="col">Peserta</th><th scope="col">Nilai rata-rata</th></tr></thead>
                        <tbody data-trend-rows></tbody>
                    </table>
                </div>
            </details>
        </div>
    </main>
</x-admin-layout>
