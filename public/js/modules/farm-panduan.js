/* =====================================================================
   Panduan 3 langkah modul Farm – Anggota 3.

   Muncul otomatis pertama kali akun Farm membuka modul.
   Dapat dibuka ulang melalui tombol bantuan.
   ===================================================================== */

(function () {
    'use strict';

    const KUNCI = 'agro_panduan_farm_v1';

    const langkah = [
        {
            title: 'Pilih kumbung',
            icon: 'info',
            html:
                'Di menu <b>Suhu &amp; Siram</b> dan ' +
                '<b>Perawatan</b>, ketuk kotak ' +
                '<b>Kumbung yang dicek</b>, lalu pilih ' +
                'kumbung tempat Anda berada.'
        },
        {
            title: 'Catat suhu dan kelembapan',
            icon: 'info',
            html:
                'Lihat alat ukur, atur angkanya dengan tombol ' +
                '<b>−</b> dan <b>+</b>, lalu tekan ' +
                '<b>Simpan Pengecekan</b>. ' +
                'Kalau muncul peringatan merah, siram kumbung ' +
                'lalu tekan <b>Sudah Disiram</b>.'
        },
        {
            title: 'Sterilisasi dan perawatan',
            icon: 'info',
            html:
                'Tekan <b>Mulai</b> pada Timer Kukusan saat ' +
                'sterilisasi dimulai. Jeda hanya kalau ada masalah. ' +
                'Di menu <b>Perawatan</b>, pilih ' +
                '<b>Selesai</b> untuk tugas yang sudah dikerjakan, ' +
                'lalu simpan.'
        }
    ];

    function tampilkan(i) {
        if (!window.Swal || i >= langkah.length) {
            try {
                localStorage.setItem(KUNCI, '1');
            } catch (err) {
                // Abaikan mode privat.
            }

            return;
        }

        const l = langkah[i];

        window.Swal.fire({
            title: l.title,
            html: l.html,
            icon: l.icon,
            progressSteps: ['1', '2', '3'],
            currentProgressStep: i,
            showCancelButton: i < langkah.length - 1,
            confirmButtonText:
                i < langkah.length - 1 ? 'Lanjut' : 'Selesai',
            cancelButtonText: 'Lewati',
            confirmButtonColor: '#164A28',
            cancelButtonColor: '#6B7280',
            reverseButtons: true
        }).then(function (hasil) {
            if (hasil.isConfirmed) {
                tampilkan(i + 1);
            } else {
                try {
                    localStorage.setItem(KUNCI, '1');
                } catch (err) {
                    // Abaikan.
                }
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-panduan-farm]')) {
            tampilkan(0);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        let sudah = false;

        try {
            sudah = localStorage.getItem(KUNCI) === '1';
        } catch (err) {
            sudah = true;
        }

        const flash = window.AGRO_FLASH || {};

        const adaFlash =
            flash.success ||
            flash.error ||
            flash.warning ||
            flash.invalid;

        if (
            !sudah &&
            document.body.classList.contains('role-farm') &&
            !adaFlash
        ) {
            setTimeout(function () {
                tampilkan(0);
            }, 400);
        }
    });

})();