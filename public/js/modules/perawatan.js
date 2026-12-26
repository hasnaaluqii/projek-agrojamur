(function () {
    'use strict';

    const AGRO = window.AGRO || {};

    document.addEventListener('change', function (e) {
        const form = e.target.closest && e.target.closest('form[data-auto-submit]');
        if (form && (e.target.matches('select') || e.target.matches('input[type="radio"]'))) {
            form.submit();
        }
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.checklistForm === undefined) { return; }
        if (form.dataset.confirmed === '1') { return; }

        const belum = form.querySelectorAll('input[type="radio"][value="Belum"]:checked').length;
        if (belum === 0) { return; }

        e.preventDefault();
        e.stopImmediatePropagation();

        const kirim = function () {
            form.dataset.confirmed = '1';
            if (AGRO.setLoading) { AGRO.setLoading(form); }
            HTMLFormElement.prototype.submit.call(form);
        };

        if (!window.Swal) {
            if (window.confirm('Masih ada ' + belum + ' tugas berstatus Belum. Simpan sebagian?')) { kirim(); }
            return;
        }

        window.Swal.fire({
            icon: 'warning',
            title: 'Masih ada ' + belum + ' tugas Belum',
            text: 'Tugas yang belum dikerjakan tetap tercatat "Belum". Simpan checklist sebagian sekarang?',
            showCancelButton: true,
            confirmButtonText: 'Simpan Sebagian',
            cancelButtonText: 'Kembali',
            confirmButtonColor: '#164A28',
            cancelButtonColor: '#6B7280',
            reverseButtons: true,
        }).then(function (hasil) {
            if (hasil.isConfirmed) { kirim(); }
        });
    }, true);
})();