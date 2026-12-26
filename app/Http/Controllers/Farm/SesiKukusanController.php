<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\JedaKukusanRequest;
use App\Models\SesiKukusan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SesiKukusanController extends Controller
{
    public function index(): View
    {
        return view('farm.kukusan.index', [
            'aktif'   => SesiKukusan::aktif()->with('pengguna')->latest('waktu_mulai')->first(),
            'riwayat' => SesiKukusan::with('pengguna')
                ->orderByDesc('waktu_mulai')->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    public function status(): JsonResponse
    {
        $sesi = SesiKukusan::aktif()->latest('waktu_mulai')->first();

        return response()->json([
            'success' => true,
            'data'    => $sesi ? [
                'id'         => $sesi->id,
                'status'     => $sesi->status,
                'sisa_detik' => $sesi->sisaDetik(),
            ] : null,
        ]);
    }

    public function mulai(): RedirectResponse
    {
        $hasil = DB::transaction(function () {
            if (SesiKukusan::aktif()->lockForUpdate()->exists()) {
                return false;
            }

            SesiKukusan::create([
                'id_pengguna'         => auth()->id(),
                'waktu_mulai'         => now(),
                'total_detik_jeda'    => 0,
                'durasi_target_menit' => (int) config('agro.durasi_kukusan_menit', 480),
                'status'              => 'Berjalan',
            ]);

            return true;
        });

        return $hasil
            ? back()->with('success', 'Timer kukusan 8 jam dimulai.')
            : back()->with('error', 'Masih ada sesi sterilisasi aktif. Selesaikan atau reset terlebih dahulu.');
    }

    public function jeda(JedaKukusanRequest $request, SesiKukusan $sesi): RedirectResponse
    {
        $alasan = $request->validated('alasan');

        $hasil = $this->ubahSesi($sesi, function (SesiKukusan $s) use ($alasan) {
            if ($s->status !== 'Berjalan') {
                return 'Timer hanya bisa dijeda saat sedang berjalan.';
            }
            if ($s->sisaDetik() === 0) {
                return 'Waktu sterilisasi sudah habis. Tekan "Konfirmasi Selesai Kukus".';
            }

            $s->update([
                'status'     => 'Dijeda',
                'waktu_jeda' => now(),
                'catatan'    => $this->tambahCatatan($s->catatan, 'Jeda: '.$alasan),
            ]);

            return null;
        });

        return $hasil ? back()->with('error', $hasil) : back()->with('warning', 'Timer dijeda. Alasan tercatat.');
    }

    public function lanjut(SesiKukusan $sesi): RedirectResponse
    {
        $hasil = $this->ubahSesi($sesi, function (SesiKukusan $s) {
            if ($s->status !== 'Dijeda' || ! $s->waktu_jeda) {
                return 'Timer tidak sedang dijeda.';
            }

            $lamaJeda = (int) $s->waktu_jeda->diffInSeconds(now());

            $s->update([
                'status'           => 'Berjalan',
                'total_detik_jeda' => $s->total_detik_jeda + max(0, $lamaJeda),
                'waktu_jeda'       => null,
                'catatan'          => $this->tambahCatatan($s->catatan, 'Dilanjutkan setelah jeda '.$this->durasiTeks($lamaJeda)),
            ]);

            return null;
        });

        return $hasil ? back()->with('error', $hasil) : back()->with('success', 'Timer kukusan dilanjutkan.');
    }

    public function reset(SesiKukusan $sesi): RedirectResponse
    {
        $hasil = $this->ubahSesi($sesi, function (SesiKukusan $s) {
            if (! in_array($s->status, ['Berjalan', 'Dijeda'], true)) {
                return 'Sesi ini sudah tidak aktif.';
            }

            $totalJeda = $s->total_detik_jeda;
            if ($s->status === 'Dijeda' && $s->waktu_jeda) {
                $totalJeda += max(0, (int) $s->waktu_jeda->diffInSeconds(now()));
            }

            $s->update([
                'status'           => 'Dibatalkan',
                'total_detik_jeda' => $totalJeda,
                'waktu_jeda'       => null,
                'waktu_selesai'    => now(),
                'catatan'          => $this->tambahCatatan($s->catatan, 'Direset oleh '.auth()->user()->nama_lengkap),
            ]);

            return null;
        });

        return $hasil ? back()->with('error', $hasil) : back()->with('success', 'Sesi sterilisasi direset (dibatalkan).');
    }

    public function selesai(SesiKukusan $sesi): RedirectResponse
    {
        $hasil = $this->ubahSesi($sesi, function (SesiKukusan $s) {
            if ($s->status !== 'Berjalan') {
                return 'Hanya sesi yang sedang berjalan yang bisa dikonfirmasi selesai.';
            }
            if ($s->sisaDetik() > 0) {
                return 'Sterilisasi belum mencapai '.($s->durasi_target_menit / 60).' jam.';
            }

            $s->update([
                'status'        => 'Selesai',
                'waktu_selesai' => $s->waktu_mulai->copy()
                    ->addMinutes($s->durasi_target_menit)
                    ->addSeconds($s->total_detik_jeda),
            ]);

            return null;
        });

        return $hasil ? back()->with('error', $hasil) : back()->with('success', 'Sterilisasi baglog selesai. Baglog siap didinginkan.');
    }

    private function ubahSesi(SesiKukusan $sesi, callable $aksi): ?string
    {
        return DB::transaction(function () use ($sesi, $aksi) {
            $terkunci = SesiKukusan::whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            return $aksi($terkunci);
        });
    }

    private function tambahCatatan(?string $catatan, string $baris): string
    {
        $baru = '['.now()->translatedFormat('j M H:i').'] '.$baris;

        return trim(($catatan ? $catatan."\n" : '').$baru);
    }

    private function durasiTeks(int $detik): string
    {
        $jam = intdiv($detik, 3600);
        $menit = intdiv($detik % 3600, 60);

        return $jam > 0 ? "{$jam} jam {$menit} menit" : ($menit > 0 ? "{$menit} menit" : "{$detik} detik");
    }
}