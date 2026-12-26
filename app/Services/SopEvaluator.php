<?php

namespace App\Services;

class SopEvaluator
{
    private const PORSI_BATAS_BAWAH = 0.25;

    public function suhuMin(): float
    {
        return (float) config('agro.suhu_min', 24);
    }

    public function suhuMax(): float
    {
        return (float) config('agro.suhu_max', 28);
    }

    public function kelembapanMin(): float
    {
        return (float) config('agro.kelembapan_min', 80);
    }

    public function kelembapanMax(): float
    {
        return (float) config('agro.kelembapan_max', 90);
    }

    public function labelSesi(int $sesiKe): string
    {
        return (string) config("agro.sesi_perawatan.$sesiKe.label", "Sesi $sesiKe");
    }

    public function mulaiSesi(int $sesiKe): string
    {
        return substr((string) config("agro.sesi_perawatan.$sesiKe.mulai", '00:00'), 0, 5);
    }

    public function sesiTerbuka(int $sesiKe, ?\DateTimeInterface $waktu = null): bool
    {
        $waktu ??= now();

        return $waktu->format('H:i') >= $this->mulaiSesi($sesiKe);
    }

    public function sesiSekarang(): int
    {
        return $this->sesiTerbuka(2) ? 2 : 1;
    }

    public function jadwalSesi(?string $jadwal, int $sesiKe): string
    {
        $bagian = array_values(array_filter(array_map('trim', explode('&', (string) $jadwal)), 'strlen'));

        if (count($bagian) < 2) {
            return trim((string) $jadwal);
        }

        return $bagian[min($sesiKe, count($bagian)) - 1];
    }

    public function evaluasiSuhu(float|string|null $suhu): array
    {
        return $this->evaluasi((float) $suhu, $this->suhuMin(), $this->suhuMax());
    }

    public function evaluasiKelembapan(float|string|null $kelembapan): array
    {
        return $this->evaluasi((float) $kelembapan, $this->kelembapanMin(), $this->kelembapanMax());
    }

    public function perluDisiram(float|string|null $suhu, float|string|null $kelembapan): bool
    {
        return (float) $suhu > $this->suhuMax() || (float) $kelembapan < $this->kelembapanMin();
    }

    public function optimal(float|string|null $suhu, float|string|null $kelembapan): bool
    {
        $s = (float) $suhu;
        $k = (float) $kelembapan;

        return $s >= $this->suhuMin() && $s <= $this->suhuMax()
            && $k >= $this->kelembapanMin() && $k <= $this->kelembapanMax();
    }

    public function batasUntukJs(): array
    {
        return [
            'suhu'       => ['min' => $this->suhuMin(), 'max' => $this->suhuMax()],
            'kelembapan' => ['min' => $this->kelembapanMin(), 'max' => $this->kelembapanMax()],
            'porsiBatasBawah' => self::PORSI_BATAS_BAWAH,
        ];
    }

    private function evaluasi(float $nilai, float $min, float $max): array
    {
        if ($nilai > $max) {
            return ['label' => 'Di Atas Ideal', 'variant' => 'warning'];
        }

        if ($nilai < $min) {
            return ['label' => 'Di Bawah Ideal', 'variant' => 'danger'];
        }

        if ($nilai < $min + ($max - $min) * self::PORSI_BATAS_BAWAH) {
            return ['label' => 'Batas Bawah', 'variant' => 'success'];
        }

        return ['label' => 'Ideal', 'variant' => 'success'];
    }
}