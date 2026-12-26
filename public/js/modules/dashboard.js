/* =====================================================================
   Modul Anggota 5 – Dashboard Untung: grafik batang Chart.js.
   Data dibaca dari <script type="application/json" data-grafik-data="...">
   yang diisi server. Satu seri per grafik (tanpa legenda); batang yang
   disorot (bulan berjalan / hari ini) hijau tua, lainnya hijau muda.
   Nilai tepat tampil di tooltip dan di tabel data di bawah grafik.
   ===================================================================== */ (function () {
    'use strict';

    function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function rupiahSingkat(n) {
        if (n >= 1e9) { return 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M'; }
        if (n >= 1e6) { return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' Jt'; }
        if (n >= 1e3) { return 'Rp ' + (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' Rb'; }
        return rupiah(n);
    }
    function kg(n) { return n.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Kg'; }

    const HIJAU_TUA = '#164A28';
    const HIJAU_MUDA = '#A9CDB4';
    const GRID = '#E8ECE6';
    const TEKS = '#5B6660';

    function buat() {
        if (typeof window.Chart === 'undefined') { return; }

        document.querySelectorAll('canvas[data-grafik]').forEach(function (canvas) {
            const sumber = document.querySelector('[data-grafik-data="' + canvas.dataset.grafik + '"]');
            if (!sumber) { return; }
            const data = JSON.parse(sumber.textContent || '[]');
            const uang = canvas.dataset.satuan === 'rupiah';

            new window.Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.map((d) => d.label),
                    datasets: [{
                        data: data.map((d) => d.nilai),
                        backgroundColor: data.map((d) => (d.sorot ? HIJAU_TUA : HIJAU_MUDA)),
                        hoverBackgroundColor: data.map((d) => (d.sorot ? HIJAU_TUA : '#8DBB9C')),
                        borderRadius: { topLeft: 4, topRight: 4 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 36,
                        categoryPercentage: 0.7,
                        barPercentage: 0.9,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 300 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            displayColors: false,
                            callbacks: {
                                title: (item) => data[item[0].dataIndex].nama,
                                label: (item) => (uang ? rupiah(item.parsed.y) : kg(item.parsed.y)),
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: GRID },
                            ticks: { color: TEKS, font: { size: 13 } },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: GRID },
                            border: { display: false },
                            ticks: {
                                color: TEKS, font: { size: 12 }, maxTicksLimit: 5,
                                callback: (v) => (uang ? rupiahSingkat(v) : v.toLocaleString('id-ID')),
                            },
                        },
                    },
                },
            });
        });
    }

    // Chart.js dimuat dengan defer di layout; skrip ini juga defer sehingga berjalan setelahnya.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', buat);
    } else {
        buat();
    }
})();