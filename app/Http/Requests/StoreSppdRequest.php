<?php

namespace App\Http\Requests;

use App\Models\SuratTugasSppd;
use App\Models\SppdPeserta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSppdRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = optional(auth()->user()->role)->nama_role;
        return in_array($role, ['SuperAdmin', 'Operator_Kepegawaian'], true);
    }

    public function rules(): array
    {
        return [
            'nomor_st'             => ['required', 'string', 'max:100'],
            'nomor_sppd'           => ['nullable', 'string', 'max:100'],
            'maksud_perjalanan'    => ['required', 'string'],
            'kategori_tujuan'      => [
                'required',
                Rule::in([
                    SuratTugasSppd::KATEGORI_DALAM_KOTA,
                    SuratTugasSppd::KATEGORI_LUAR_DAERAH,
                ]),
            ],
            'lokasi_tujuan'        => ['required', 'string', 'max:150'],
            'tgl_berangkat'        => ['required', 'date'],
            'tgl_kembali'          => ['required', 'date', 'after_or_equal:tgl_berangkat'],
            'sumber_anggaran'      => ['nullable', 'string', 'max:150'],
            'file_st'              => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'peserta'              => ['required', 'array', 'min:1'],
            'peserta.*.pegawai_id' => ['required', 'integer', 'distinct', 'exists:pegawai,id'],
            'peserta.*.peran_tim'  => [
                'required',
                Rule::in([
                    SppdPeserta::PERAN_PENANGGUNG_JAWAB,
                    SppdPeserta::PERAN_KETUA_TIM,
                    SppdPeserta::PERAN_ANGGOTA,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'peserta.required'              => 'Minimal 1 pegawai harus dipilih sebagai peserta perjalanan dinas.',
            'peserta.*.pegawai_id.distinct' => 'Terdapat pegawai yang dipilih lebih dari satu kali dalam tim.',
            'tgl_kembali.after_or_equal'    => 'Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.',
            'file_st.mimes'                 => 'Dokumen Surat Tugas harus berformat PDF (maksimal 5 MB).',
        ];
    }
}