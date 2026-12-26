<?php

namespace App\Http\Requests\Farm;

use App\Models\SopPerawatan;
use App\Services\SopEvaluator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SimpanChecklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $aturan = [
            'id_kumbung' => ['required', 'integer', 'exists:kumbung,id'],
            'sesi_ke'    => ['required', 'integer', 'in:1,2'],
            'status'     => ['required', 'array'],
        ];

        foreach (SopPerawatan::pluck('id') as $idSop) {
            $aturan['status.'.$idSop] = ['required', 'in:Selesai,Belum'];
        }

        return $aturan;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $sesiKe = (int) $this->input('sesi_ke');

                if ($validator->errors()->has('sesi_ke') || ! in_array($sesiKe, [1, 2], true)) {
                    return;
                }

                $sop = app(SopEvaluator::class);

                if (! $sop->sesiTerbuka($sesiKe)) {
                    $validator->errors()->add(
                        'sesi_ke',
                        'Checklist '.$sop->labelSesi($sesiKe).' baru bisa diisi mulai pukul '.$sop->mulaiSesi($sesiKe).'.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'id_kumbung.required' => 'Pilih lokasi kumbung terlebih dahulu.',
            'id_kumbung.exists'   => 'Kumbung yang dipilih tidak terdaftar.',
            'sesi_ke.in'          => 'Sesi perawatan hanya Sesi 1 (pagi) atau Sesi 2 (sore).',
            'status.required'     => 'Status tugas perawatan wajib diisi.',
            'status.*.required'   => 'Setiap tugas perawatan wajib dipilih Selesai atau Belum.',
            'status.*.in'         => 'Status tugas hanya boleh Selesai atau Belum.',
        ];
    }

    public function attributes(): array
    {
        return [
            'id_kumbung' => 'Kumbung',
            'sesi_ke'    => 'Sesi',
            'status'     => 'Status tugas',
        ];
    }
}