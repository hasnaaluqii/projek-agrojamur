/* =====================================================================
   Agro Jamur Pabuaran – app.js (JavaScript murni, tanpa build tool)

   Pemilik: Anggota 1

   Perilaku umum yang dipakai semua modul:
   - Ikon Lucide
   - Stepper tombol minus dan plus
   - Input Rupiah
   - Konfirmasi SweetAlert2
   - Loading tombol submit
   - Tampil/sembunyi kata sandi
   - Toast session flash
   ===================================================================== */

(function () {
    'use strict';

    const AGRO = (window.AGRO = window.AGRO || {});

    /* ---------- Util angka ---------- */

    const formatAngka = (n, desimal = 0) =>
        Number(n).toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: desimal
        });

    const formatRupiah = (n) =>
        'Rp ' + formatAngka(Math.round(Number(n) || 0));

    const desimalDari = (step) => {
        const s = String(step);

        return s.includes('.')
            ? s.split('.')[1].length
            : 0;
    };

    AGRO.formatAngka = formatAngka;
    AGRO.formatRupiah = formatRupiah;

    /* ---------- Ikon Lucide ---------- */

    AGRO.renderIcons = function () {
        if (
            window.lucide &&
            typeof window.lucide.createIcons === 'function'
        ) {
            window.lucide.createIcons();
        }
    };

    /* ---------- Toast dan dialog SweetAlert2 ---------- */

    AGRO.toast = function (icon, title) {
        if (!window.Swal) {
            return;
        }

        window.Swal.fire({
            toast: true,
            position: 'top',
            icon,
            title,
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true
        });
    };

    AGRO.confirm = function (opsi) {
        if (!window.Swal) {
            return Promise.resolve(
                window.confirm(
                    opsi.text || opsi.title || 'Lanjutkan?'
                )
            );
        }

        const bahaya = opsi.variant === 'danger';

        return window.Swal.fire({
            title: opsi.title || 'Apakah Anda yakin?',
            text: opsi.text || '',
            icon: opsi.icon || (
                bahaya ? 'warning' : 'question'
            ),
            showCancelButton: true,
            confirmButtonText: opsi.confirmText || 'Ya, lanjutkan',
            cancelButtonText: opsi.cancelText || 'Batal',
            confirmButtonColor: bahaya ? '#DC2626' : '#164A28',
            cancelButtonColor: '#6B7280',
            reverseButtons: true,
            focusCancel: bahaya
        }).then((hasil) => hasil.isConfirmed);
    };

    /* ---------- Loading tombol submit ---------- */

    AGRO.setLoading = function (form) {
        const tombol = form.querySelectorAll(
            'button[type="submit"], button:not([type])'
        );

        tombol.forEach((btn) => {
            if (btn.classList.contains('is-loading')) {
                return;
            }

            btn.dataset.originalHtml = btn.innerHTML;

            btn.classList.add('is-loading');
            btn.disabled = true;

            btn.innerHTML =
                '<span class="spinner" aria-hidden="true"></span> ' +
                (btn.dataset.loadingText || 'Memproses...');
        });
    };

    AGRO.resetLoading = function (form) {
        form.querySelectorAll('.is-loading').forEach((btn) => {
            btn.classList.remove('is-loading');
            btn.disabled = false;

            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    };

    // Kembalikan tombol jika halaman dibuka dari cache browser.

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            document.querySelectorAll('form').forEach(
                AGRO.resetLoading
            );
        }
    });

    /* ---------- Submit form: konfirmasi dan loading ---------- */

    document.addEventListener('submit', function (e) {
        const form = e.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (
            form.dataset.confirm !== undefined &&
            form.dataset.confirmed !== '1'
        ) {
            e.preventDefault();

            AGRO.confirm({
                title: form.dataset.confirmTitle,
                text: form.dataset.confirm,
                confirmText: form.dataset.confirmButton,
                variant: form.dataset.confirmVariant
            }).then((ok) => {
                if (!ok) {
                    return;
                }

                form.dataset.confirmed = '1';

                if (form.dataset.noLoading === undefined) {
                    AGRO.setLoading(form);
                }

                HTMLFormElement.prototype.submit.call(form);
            });

            return;
        }

        if (
            form.dataset.noLoading === undefined &&
            !e.defaultPrevented
        ) {
            setTimeout(() => AGRO.setLoading(form), 0);
        }
    });

    /* ---------- Stepper ---------- */

    function nilaiStepper(input, nilaiBaru) {
        const min = input.min !== ''
            ? parseFloat(input.min)
            : -Infinity;

        const max = input.max !== ''
            ? parseFloat(input.max)
            : Infinity;

        const d = desimalDari(input.step || 1);

        let v = Math.min(
            max,
            Math.max(min, nilaiBaru)
        );

        v = Number(v.toFixed(d));

        input.value = v;

        input.dispatchEvent(
            new Event('input', { bubbles: true })
        );

        input.dispatchEvent(
            new Event('change', { bubbles: true })
        );
    }

    /* ---------- Input Rupiah ---------- */

    function setRupiah(input, angkaBaru) {
        const n = Math.max(
            0,
            parseInt(angkaBaru, 10) || 0
        );

        input.value = n ? formatAngka(n) : '';

        const hidden = input.dataset.rupiahTarget
            ? document.querySelector(input.dataset.rupiahTarget)
            : input.parentElement.querySelector(
                '[data-rupiah-value]'
            );

        if (hidden) {
            hidden.value = n || '';

            hidden.dispatchEvent(
                new Event('change', { bubbles: true })
            );
        }

        input.dispatchEvent(
            new CustomEvent('rupiah:change', {
                bubbles: true,
                detail: {
                    value: n
                }
            })
        );
    }

    AGRO.setRupiah = setRupiah;

    /* ---------- Event klik ---------- */

    document.addEventListener('click', function (e) {

        /* Tombol minus dan plus */

        const tombolStep = e.target.closest('[data-step]');

        if (tombolStep) {
            const wadah = tombolStep.closest('[data-stepper]');

            const input = wadah &&
                wadah.querySelector('[data-stepper-input]');

            if (input) {
                const step = parseFloat(input.step) || 1;

                const arah =
                    parseFloat(tombolStep.dataset.step) || 0;

                nilaiStepper(
                    input,
                    (parseFloat(input.value) || 0) + arah * step
                );
            }

            return;
        }

        /* Tombol cepat menambah angka */

        const tombolCepat = e.target.closest('[data-quick-add]');

        if (tombolCepat) {
            const wadah = tombolCepat.closest('[data-stepper]');

            const input = wadah &&
                wadah.querySelector('[data-stepper-input]');

            if (input) {
                nilaiStepper(
                    input,
                    (parseFloat(input.value) || 0) +
                    parseFloat(tombolCepat.dataset.quickAdd)
                );
            }

            return;
        }

        /* Tombol preset angka */

        const tombolSet = e.target.closest('[data-quick-set]');

        if (tombolSet) {
            const wadah = tombolSet.closest('[data-stepper]');

            const input = wadah &&
                wadah.querySelector('[data-stepper-input]');

            if (input) {
                nilaiStepper(
                    input,
                    parseFloat(tombolSet.dataset.quickSet)
                );

                wadah.querySelectorAll('[data-quick-set]')
                    .forEach((b) => {
                        b.classList.toggle(
                            'is-active',
                            b === tombolSet
                        );
                    });
            }

            return;
        }

        /* Tombol cepat Rupiah */

        const tombolRupiah = e.target.closest(
            '[data-rupiah-add]'
        );

        if (tombolRupiah) {
            const target = document.querySelector(
                tombolRupiah.dataset.target || '[data-rupiah]'
            );

            if (target) {
                const sekarang = parseInt(
                    String(target.value).replace(/\D/g, ''),
                    10
                ) || 0;

                const mode = tombolRupiah.dataset.mode || 'add';

                const nominal = parseInt(
                    tombolRupiah.dataset.rupiahAdd,
                    10
                ) || 0;

                setRupiah(
                    target,
                    mode === 'set'
                        ? nominal
                        : sekarang + nominal
                );
            }

            return;
        }

        /* Tampil atau sembunyikan kata sandi */

        const tombolSandi = e.target.closest(
            '[data-toggle-password]'
        );

        if (tombolSandi) {
            const input = document.querySelector(
                tombolSandi.dataset.togglePassword
            );

            if (input) {
                const tampil = input.type === 'password';

                input.type = tampil
                    ? 'text'
                    : 'password';

                tombolSandi.setAttribute(
                    'aria-label',
                    tampil
                        ? 'Sembunyikan kata sandi'
                        : 'Tampilkan kata sandi'
                );

                tombolSandi.innerHTML =
                    '<i data-lucide="' +
                    (tampil ? 'eye-off' : 'eye') +
                    '"></i>';

                AGRO.renderIcons();
            }
        }
    });

    /* ---------- Format input Rupiah ---------- */

    document.addEventListener('input', function (e) {
        const input = e.target;

        if (
            input.matches &&
            input.matches('[data-rupiah]')
        ) {
            const posisiDariAkhir =
                input.value.length -
                (input.selectionStart || 0);

            setRupiah(
                input,
                String(input.value).replace(/\D/g, '')
            );

            const pos = Math.max(
                0,
                input.value.length - posisiDariAkhir
            );

            try {
                input.setSelectionRange(pos, pos);
            } catch (err) {
                // Abaikan jika browser tidak mendukung.
            }
        }
    });

    /* ---------- Inisialisasi ---------- */

    document.addEventListener('DOMContentLoaded', function () {

        /* Aktifkan ikon Lucide */

        AGRO.renderIcons();

        /* Format awal input Rupiah */

        document.querySelectorAll('[data-rupiah]')
            .forEach((el) => {
                if (el.value) {
                    setRupiah(
                        el,
                        String(el.value).replace(/\D/g, '')
                    );
                }
            });

        /* Toast dari session Laravel */

        const flash = window.AGRO_FLASH || {};

        if (flash.success) {
            AGRO.toast('success', flash.success);
        } else if (flash.error) {
            AGRO.toast('error', flash.error);
        } else if (flash.warning) {
            AGRO.toast('warning', flash.warning);
        } else if (flash.invalid) {
            AGRO.toast('error', flash.invalid);
        }

        /* Konfirmasi melalui link */

        document.querySelectorAll('[data-confirm-link]')
            .forEach((a) => {

                a.addEventListener('click', function (ev) {
                    ev.preventDefault();

                    AGRO.confirm({
                        text: a.dataset.confirmLink,
                        variant: a.dataset.confirmVariant
                    }).then((ok) => {
                        if (ok) {
                            window.location.href = a.href;
                        }
                    });
                });

            });
    });

})();