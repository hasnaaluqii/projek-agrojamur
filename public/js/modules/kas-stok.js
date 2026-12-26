/* =====================================================================
   Modul Anggota 5 – Stok Gudang & Uang Keluar.
   - [data-pilih-bahan]: satuan di samping kolom jumlah mengikuti bahan yang dipilih.
   - [data-catat-beli]: kolom nominal pembelian hanya tampil jika "Catat sebagai
     pengeluaran" dicentang. Tanpa JavaScript kolom tetap tampil.
   Format rupiah dan tombol cepat +50rb dll. ditangani public/js/app.js.
   ===================================================================== */ (function () {
    'use strict';

    document.querySelectorAll('[data-pilih-bahan]').forEach(function (select) {
        const label = document.querySelector(select.dataset.pilihBahan);
        if (!label) { return; }
        function perbarui() {
            const opsi = select.options[select.selectedIndex];
            label.textContent = (opsi && opsi.dataset.satuan) || '';
        }
        select.addEventListener('change', perbarui);
        perbarui();
    });

    document.querySelectorAll('[data-catat-beli]').forEach(function (cek) {
        const kolom = document.querySelector(cek.dataset.catatBeli);
        if (!kolom) { return; }
        function perbarui() { kolom.hidden = !cek.checked; }
        cek.addEventListener('change', perbarui);
        perbarui();
    });

    /* Kategori "Lainnya": keterangan menjadi wajib (server tetap memvalidasi). */
    const ketLainnya = document.querySelector('[data-wajib-jika-lainnya]');
    if (ketLainnya) {
        document.querySelectorAll('input[name="kategori"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                ketLainnya.required = radio.checked && radio.value === 'Lainnya';
            });
        });
    }

    /* Foto nota: ketuk thumbnail [data-nota-zoom] → gambar diperbesar dalam <dialog>.
       Tanpa dukungan <dialog>/JavaScript, tautan membuka gambar penuh di tab baru. */
    const thumbs = document.querySelectorAll('[data-nota-zoom]');
    if (thumbs.length && typeof HTMLDialogElement === 'function') {
        const dialog = document.createElement('dialog');
        dialog.className = 'nota-dialog';
        dialog.innerHTML = '<img alt=""><button type="button" class="btn btn--outline btn--sm nota-dialog__tutup">Tutup</button>';
        document.body.appendChild(dialog);
        const img = dialog.querySelector('img');

        dialog.querySelector('.nota-dialog__tutup').addEventListener('click', function () { dialog.close(); });
        // Ketuk di luar gambar menutup dialog
        dialog.addEventListener('click', function (e) { if (e.target === dialog) { dialog.close(); } });
        thumbs.forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                img.src = a.href;
                img.alt = (a.querySelector('img') || {}).alt || 'Foto nota';
                dialog.showModal();
            });
        });
    }
})();