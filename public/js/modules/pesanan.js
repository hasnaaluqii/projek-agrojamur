(function () {
    'use strict';

    function rupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function angka(n) {
        return (Math.round(n * 100) / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    document.querySelectorAll('[data-total-pesanan]').forEach(function (kotak) {
        const form = kotak.closest('form');
        if (!form) { return; }

        const inputKg = form.querySelector('[name="jumlah_kg"]');
        const inputHarga = form.querySelector('[name="harga_per_kg"]');
        const nilai = kotak.querySelector('[data-total-nilai]');
        const rumus = kotak.querySelector('[data-total-rumus]');
        if (!inputKg || !inputHarga || !nilai) { return; }

        function perbarui() {
            const kg = Math.max(0, parseFloat(String(inputKg.value).replace(',', '.')) || 0);
            const harga = Math.max(0, parseInt(String(inputHarga.value).replace(/\D/g, ''), 10) || 0);
            nilai.textContent = rupiah(kg * harga);
            if (rumus) { rumus.textContent = angka(kg) + ' Kg × ' + rupiah(harga) + ' per Kg'; }
        }

        ['input', 'change'].forEach(function (ev) {
            inputKg.addEventListener(ev, perbarui);
            inputHarga.addEventListener(ev, perbarui);
        });
        form.addEventListener('rupiah:change', perbarui);
        
        document.addEventListener('DOMContentLoaded', perbarui);
        perbarui();
    });
})();