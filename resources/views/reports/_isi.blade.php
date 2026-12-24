@php
    $r = $rekap['ringkasan'];
    $tp = $rekap['totalPesanan'];
@endphp

<h2>1. Ringkasan</h2>
<table>
    <tr><th style="width: 50%">Uang masuk</th><td class="text-right">{{ rupiah($r['uang_masuk']) }}</td></tr>
    <tr><th>Uang keluar</th><td class="text-right">{{ rupiah($r['uang_keluar']) }}</td></tr>
    <tr><th>Untung bersih</th><td class="text-right"><strong>{{ rupiah($r['untung']) }}</strong></td></tr>
    <tr><th>Total panen</th><td class="text-right">{{ angka($r['total_panen']) }} Kg</td></tr>
    <tr><th>Rata-rata panen harian</th><td class="text-right">{{ angka($r['rata_panen']) }} Kg/hari (dari {{ $r['hari_periode'] }} hari)</td> </tr>
    <tr><th>Efisiensi baglog</th>
        <td class="text-right">{{ $r['efisiensi'] !== null ? angka($r['efisiensi'], 1).'% ('.angka($r['baglog_bagus']).' bagus dari '.angka($r['baglog_baru']).' baglog)' : 'Belum ada baglog baru' }}</td></tr> </table>

<h2>2. Pesanan ({{ angka($rekap['pesanan']->count()) }})</h2>
@if ($rekap['pesanan']->isEmpty())
    <p class="kosong">Belum ada catatan pada periode ini.</p>
@else
    <table>
        <thead>
            <tr>
                <th>Tanggal</th><th>Pembeli</th><th class="text-right">Kg</th><th class="text-right">Harga/Kg</th>
                <th>Metode kirim</th><th class="text-right">Total</th> <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rekap['pesanan'] as $ps)
                <tr>
                    <td>{{ tanggal_id($ps->tanggal_pesan) }}</td>
                    <td>{{ $ps->nama_pembeli }}</td>
                    <td class="text-right">{{ angka($ps->jumlah_kg) }}</td>
                    <td class="text-right">{{ rupiah($ps->harga_per_kg) }} </td>
                    <td>{{ $ps->metode_kirim === 'Gojek Grab' ? 'Gojek/Grab' : $ps->metode_kirim }}</td>
                    <td class="text-right">{{ rupiah($ps->total_harga) }} </td>
                    <td>{{ $ps->status_bayar }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">Jumlah</th>
                <th class="text-right">{{ angka($tp['kg']) }}</th>
                <th></th><th></th>
                <th class="text-right">{{ rupiah($tp['nilai']) }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
    <p class="catatan">Lunas {{ rupiah($tp['lunas']) }}, belum dibayar {{ rupiah($tp['belum']) }}.</p>
@endif

<h2>3. Pengeluaran per kategori</h2>
@if ($rekap['pengeluaran']->isEmpty())
    <p class="kosong">Belum ada catatan pada periode ini.</p>
@else
    <table>
        <thead><tr><th>Kategori</th><th class="text-right">Transaksi</th><th class="text-right">Total</th></tr></thead>
        <tbody>
            @foreach ($rekap['perKategori'] as $k)
                <tr>
                    <td>{{ $k['kategori'] }}</td>
                    <td class="text-right">{{ angka($k['jumlah']) }}</td>
                    <td class="text-right">{{ rupiah($k['total']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="2">Jumlah</th><th class="text-right">{{ rupiah($r['uang_keluar']) }}</th></tr></tfoot>
    </table>

    <h3>Rincian pengeluaran</h3>
    <table>
        <thead><tr><th>Waktu</th><th>Kategori</th><th>Keterangan</th><th class="text-right">Nominal</th></tr></thead>
        <tbody>
            @foreach ($rekap['pengeluaran'] as $kas)
                <tr>
                    <td>{{ waktu_id($kas->waktu_transaksi) }}</td>
                    <td>{{ $kas->kategori }}</td>
                    <td>{{ $kas->keterangan ?: '-' }}</td>
                    <td class="text-right">{{ rupiah($kas->nominal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>4. Panen harian dan produksi baglog</h2>
@if ($rekap['produksi']->isEmpty())
    <p class="kosong">Belum ada catatan pada periode ini.</p>
@else
    <table>
        <thead>
            <tr><th>Tanggal</th><th class="text-right">Panen (Kg)</th><th class="text-right">Baglog baru</th>
                <th class="text-right">Rusak</th><th class="text-right">Bagus</th></tr>
        </thead>
        <tbody>
            @foreach ($rekap['produksi'] as $p)
                <tr>
                    <td>{{ tanggal_id($p['tanggal']) }}</td>
                    <td class="text-right">{{ angka($p['panen']) }}</td>
                    <td class="text-right">{{ angka($p['baru']) }}</td>
                    <td class="text-right">{{ angka($p['rusak']) }}</td>
                    <td class="text-right">{{ angka($p['bagus']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>Jumlah</th>
                <th class="text-right">{{ angka($r['total_panen']) }}</th>
                <th class="text-right">{{ angka($r['baglog_baru']) }}</th>
                <th class="text-right">{{ angka($r['baglog_rusak']) }}</th>
                <th class="text-right">{{ angka($r['baglog_bagus']) }}</th>
            </tr>
        </tfoot>
    </table>
@endif

<h2>5. Retur ({{ angka($rekap['retur']->count()) }})</h2>
@if ($rekap['retur']->isEmpty())
    <p class="kosong">Belum ada catatan pada periode ini.</p>
@else
    <table>
        <thead><tr><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th><th class="text-right">Jumlah</th><th>Status</th></tr></thead>
        <tbody>
            @foreach ($rekap['retur'] as $rt)
                <tr>
                    <td>{{ tanggal_id($rt->tanggal_retur) }}</td>
                    <td>{{ $rt->nama_pelanggan }}</td>
                    <td>{{ $rt->jenis_retur === 'Baglog' ? 'Baglog (garansi)' : 'Jamur' }}</td>
                    <td class="text-right">{{ angka($rt->jumlah) }} {{ $rt->jenis_retur === 'Baglog' ? 'baglog' : 'Kg' }}</td>
                    <td>{{ $rt->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>6. Stok bahan akhir periode</h2>
<table>
    <thead><tr><th>Bahan</th><th class="text-right">Stok</th><th class="text-right">Batas minimum</th><th>Status</th></tr></thead>
    <tbody>
        @foreach ($rekap['stok'] as $s)
            <tr>
                <td>{{ $s['nama'] }}</td>
                <td class="text-right">{{ angka($s['stok']) }} {{ $s['satuan'] }}</td>
                <td class="text-right">{{ angka($s['batas']) }} {{ $s['satuan'] }}</td>
                <td>{{ $s['status'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="catatan">Stok akhir periode dihitung dari stok sekarang dikurangi bahan masuk dan ditambah pemakaian setelah {{ tanggal_id($rekap['akhir']) }}. </p>