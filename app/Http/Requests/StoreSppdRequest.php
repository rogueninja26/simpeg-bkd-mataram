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
            'jenis_dokumen'             => ['nullable', 'string', Rule::in(['HANYA_ST', 'ST_DAN_SPPD_BKD', 'ST_BIAYA_LUAR'])],
            'kode_klasifikasi'          => ['nullable', 'string', 'max:30'],
            'nomor_st'                  => ['required', 'string', 'max:100'],
            'nomor_sppd'                => ['nullable', 'string', 'max:100'],
            'maksud_perjalanan'         => ['required', 'string'],
            'kategori_tujuan'           => [
                'required',
                Rule::in([
                    SuratTugasSppd::KATEGORI_DALAM_KOTA,
                    SuratTugasSppd::KATEGORI_LUAR_DAERAH,
                    SuratTugasSppd::KATEGORI_ANGGARAN_OPD_LAIN,
                ]),
            ],
            'lokasi_tujuan'             => ['required', 'string', 'max:150'],
            'tgl_berangkat'             => ['required', 'date'],
            'tgl_kembali'               => ['required', 'date', 'after_or_equal:tgl_berangkat'],
            'sumber_anggaran'           => ['nullable', 'string', 'max:150'],
            'instansi_anggaran_luar'    => ['nullable', 'string', 'max:200'],
            'instansi_pemberi_anggaran' => ['nullable', 'string', 'max:200'],
            'dasar_surat_opd_lain'      => ['nullable', 'string', 'max:500'],
            'file_st'                   => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'peserta'                   => ['required', 'array', 'min:1'],
            'peserta.*.pegawai_id'      => ['required', 'integer', 'distinct', 'exists:pegawai,id'],
            'peserta.*.peran_tim'       => [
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