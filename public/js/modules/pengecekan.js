(function () {
    'use strict';

    const AGRO = window.AGRO || {};

    document.addEventListener('change', function (e) {
        const form = e.target.closest && e.target.closest('form[data-auto-submit]');
        if (form && (e.target.matches('select') || e.target.matches('input[type="radio"]'))) {
            form.submit();
        }
    });

    function evaluasi(nilai, batas, porsiBawah) {
        if (nilai > batas.max) { return { label: 'Di Atas Ideal', variant: 'warning' }; }
        if (nilai < batas.min) { return { label: 'Di Bawah Ideal', variant: 'danger' }; }
        if (nilai < batas.min + (batas.max - batas.min) * porsiBawah) { return { label: 'Batas Bawah', variant: 'success' }; }
        return { label: 'Ideal', variant: 'success' };
    }

    document.querySelectorAll('form[data-sop-form]').forEach(function (form) {
        let sop;
        try { sop = JSON.parse(form.dataset.sop || '{}'); } catch (err) { return; }
        if (!sop.suhu) { return; }

        const pasangan = [
            { input: form.querySelector('[name="suhu_celsius"]'), badge: form.querySelector('[data-eval-badge="suhu"]'), batas: sop.suhu },
            { input: form.querySelector('[name="kelembapan_persen"]'), badge: form.querySelector('[data-eval-badge="kelembapan"]'), batas: sop.kelembapan },
        ];

        pasangan.forEach(function (p) {
            if (!p.input || !p.badge) { return; }
            const perbarui = function () {
                const n = parseFloat(String(p.input.value).replace(',', '.'));
                if (isNaN(n)) { return; }
                const hasil = evaluasi(n, p.batas, sop.porsiBatasBawah || 0.25);
                p.badge.textContent = hasil.label;
                p.badge.className = p.badge.className.replace(/badge--\w+/g, '').trim() + ' badge--' + hasil.variant;

                const wadah = p.input.closest('[data-stepper]');
                if (wadah) {
                    wadah.querySelectorAll('[data-quick-set]').forEach(function (b) {
                        b.classList.toggle('is-active', parseFloat(b.dataset.quickSet) === n);
                    });
                }
            };
            p.input.addEventListener('input', perbarui);
            p.input.addEventListener('change', perbarui);
        });
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.jedaForm === undefined) { return; }

        const input = form.querySelector('[name="alasan"]');
        if (input && input.value.trim().length >= 3) { return; }

        e.preventDefault();
        e.stopImmediatePropagation();

        const kirim = function (alasan) {
            input.value = alasan;
            if (AGRO.setLoading) { AGRO.setLoading(form); }
            HTMLFormElement.prototype.submit.call(form);
        };

        if (!window.Swal) {
            const jawab = window.prompt('Alasan jeda darurat (contoh: gas habis):', '');
            if (jawab && jawab.trim().length >= 3) { kirim(jawab.trim()); }
            return;
        }

        window.Swal.fire({
            title: 'Jeda Sterilisasi?',
            html: 'Jeda hanya kalau ada masalah, misalnya api mati atau gas habis. Waktu jeda tidak dihitung.',
            icon: 'warning',
            input: 'text',
            inputLabel: 'Kenapa dijeda? (wajib diisi)',
            inputPlaceholder: 'Contoh: gas habis, api kompor mati',
            inputAttributes: { maxlength: 200, autocapitalize: 'sentences' },
            showCancelButton: true,
            confirmButtonText: 'Jeda',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#D97706',
            cancelButtonColor: '#6B7280',
            reverseButtons: true,
            inputValidator: function (nilai) {
                if (!nilai || nilai.trim().length < 3) { return 'Alasan jeda wajib diisi (minimal 3 karakter).'; }
                return null;
            },
        }).then(function (hasil) {
            if (hasil.isConfirmed) { kirim(hasil.value.trim()); }
        });
    }, true);

    const timer = document.querySelector('[data-timer]');
    if (!timer) { return; }

    const tampilan = timer.querySelector('[data-timer-display]');
    const keterangan = timer.querySelector('[data-timer-caption]');
    const kontrol = timer.querySelector('[data-timer-controls]');
    const formSelesai = timer.querySelector('[data-timer-done]');
    const statusAwal = timer.dataset.status;
    let selesaiPada = Date.now() + (parseInt(timer.dataset.sisa, 10) || 0) * 1000;
    let jalan = null;

    const dua = (n) => String(n).padStart(2, '0');
    function format(detik) {
        detik = Math.max(0, detik);
        return dua(Math.floor(detik / 3600)) + ':' + dua(Math.floor((detik % 3600) / 60)) + ':' + dua(detik % 60);
    }

    function waktuHabis(beriTahu) {
        if (jalan) { clearInterval(jalan); jalan = null; }
        tampilan.textContent = '00:00:00';
        keterangan.textContent = 'Waktu sterilisasi habis. Matikan api, lalu tekan Konfirmasi Selesai Kukus.';
        timer.classList.add('is-done');
        if (kontrol) { kontrol.hidden = true; }
        if (formSelesai) { formSelesai.hidden = false; }

        if (beriTahu && window.Swal) {
            window.Swal.fire({
                icon: 'success',
                title: 'Sterilisasi selesai',
                text: 'Sudah 8 jam. Matikan api, lalu tekan Konfirmasi Selesai Kukus agar tercatat.',
                confirmButtonText: 'Oke',
                confirmButtonColor: '#164A28',
            });
        }
    }

    function detak() {
        const sisa = Math.ceil((selesaiPada - Date.now()) / 1000);
        if (sisa <= 0) { waktuHabis(true); return; }
        tampilan.textContent = format(sisa);
    }

    if (statusAwal === 'Berjalan') {
        if (parseInt(timer.dataset.sisa, 10) > 0) {
            detak();
            jalan = setInterval(detak, 1000);
        } else {
            const kunci = 'agro_kukusan_habis_' + (formSelesai ? formSelesai.action : '');
            const sudah = window.sessionStorage && sessionStorage.getItem(kunci);
            waktuHabis(!sudah);
            if (window.sessionStorage) { sessionStorage.setItem(kunci, '1'); }
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState !== 'visible' || !timer.dataset.statusUrl) { return; }

        fetch(timer.dataset.statusUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then((r) => (r.ok ? r.json() : null))
            .then(function (json) {
                if (!json) { return; }
                const data = json.data;
                const statusServer = data ? data.status : 'Siap';
                if (statusServer !== statusAwal) { window.location.reload(); return; }
                if (data && data.status === 'Berjalan') {
                    selesaiPada = Date.now() + data.sisa_detik * 1000;
                    if (data.sisa_detik <= 0) { waktuHabis(true); } else if (!jalan) { detak(); jalan = setInterval(detak, 1000); }
                }
            })
            .catch(function () {  });
    });
})();