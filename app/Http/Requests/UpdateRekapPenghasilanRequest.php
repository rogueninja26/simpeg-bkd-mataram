<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRekapPenghasilanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && in_array($user->role->nama_role, ['SuperAdmin', 'Operator_Kepegawaian'], true);
    }

    public function rules(): array
    {
        return [
            'pagu_dasar' => ['required', 'numeric', 'min:0'],
            'skor_disiplin_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'skor_kinerja_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'potongan_absensi' => ['nullable', 'numeric', 'min:0'],
            'potongan_pajak_pph21' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'skor_kinerja_persen.required' => 'Skor kinerja wajib diisi.',
            'skor_kinerja_persen.max' => 'Skor kinerja maksimal 100%.',
            'skor_disiplin_persen.max' => 'Skor disiplin maksimal 100%.',
        ];
    }
}