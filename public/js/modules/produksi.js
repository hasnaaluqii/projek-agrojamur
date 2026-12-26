/* =====================================================================
   Modul Anggota 2 – Baglog & Panen dan Retur.
   - [data-bahan-preview]: pratinjau kebutuhan bahan = takaran × jumlah baglog baru.
     Hanya tampilan; stok yang sebenarnya dihitung ulang dan dipotong di server.
   - [data-tabs]: tab "Retur Baglog | Retur Jamur" tanpa memuat ulang halaman.
     Tanpa JavaScript kedua form tetap tampil.
   ===================================================================== */
(function () {
    'use strict';
    function formatAngka(n) {
        const bulat = Math.round(n * 100) / 100;
        return bulat.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    // ---------- Pratinjau kebutuhan bahan ----------
    document.querySelectorAll('[data-bahan-preview]').forEach(function (wadah) {
        const input = document.getElementById(wadah.dataset.bahanPreview);
        if (!input) { return; }

        // Pada form edit, pemakaian lama dikembalikan dulu sebelum dipotong ulang
        const kembalikan = wadah.dataset.bahanKembali === '1';

        function perbarui() {
            const jumlah = Math.max(0, parseInt(input.value, 10) || 0);
            wadah.querySelectorAll('[data-takaran]').forEach(function (baris) {
                const takaran = parseFloat(baris.dataset.takaran) || 0;
                const stok = (parseFloat(baris.dataset.stok) || 0) + (kembalikan ? (parseFloat(baris.dataset.lama) || 0) : 0);
                const butuh = Math.round(takaran * jumlah * 100) / 100;
                const keluaran = baris.querySelector('[data-butuh]');
                if (keluaran) { keluaran.textContent = formatAngka(butuh) + ' ' + baris.dataset.satuan; }
                baris.classList.toggle('is-kurang', butuh > stok);
            });
        }

        input.addEventListener('input', perbarui);
        input.addEventListener('change', perbarui);
        perbarui();
    });

    // ---------- Tab retur ----------
    document.querySelectorAll('[data-tabs]').forEach(function (wadah) {
        const radios = wadah.querySelectorAll('[data-tab-switch] input[type="radio"]');
        const panel = wadah.querySelectorAll('[data-tab-panel]');

        function tampilkan(nilai) {
            panel.forEach(function (p) { p.hidden = p.dataset.tabPanel !== nilai; });
        }
        radios.forEach(function (r) {
            r.addEventListener('change', function () { if (r.checked) { tampilkan(r.value); } });
            if (r.checked) { tampilkan(r.value); }
        });
    });

    // ---------- Sisa kg pesanan yang dapat diretur ----------
    document.querySelectorAll('[data-pilih-pesanan]').forEach(function (select) {
        const info = document.querySelector(select.dataset.pilihPesanan);
        if (!info) { return; }

        function perbarui() {
            const opsi = select.options[select.selectedIndex];
            info.textContent = opsi && opsi.dataset.sisa
                ? 'Sisa yang bisa diretur: ' + formatAngka(parseFloat(opsi.dataset.sisa)) + ' Kg.'
                : '';
        }

        select.addEventListener('change', perbarui);
        perbarui();
    });
})();