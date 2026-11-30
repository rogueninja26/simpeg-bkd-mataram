<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterReferensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role && $this->user()->role->nama_role === 'SuperAdmin';
    }

    public function rules(): array
    {
        $tab = $this->input('tab', 'jabatan');
        $id  = $this->route('id');

        if ($tab === 'jabatan') {
            return [
                'nama_jabatan'   => ['required', 'string', 'max:150'],
                'jenis_jabatan'  => ['required', Rule::in(['Struktural', 'Fungsional', 'Pelaksana', 'Non_ASN'])],
                'eselon'         => ['nullable', 'string', 'max:20'],
                'kelas_jabatan'  => ['nullable', 'integer', 'min:1', 'max:17'],
                'pagu_tpp_dasar' => ['required', 'numeric', 'min:0'],
            ];
        }

        if ($tab === 'unit_kerja') {
            return [
                'kode_unit' => ['required', 'string', 'max:20', Rule::unique('master_unit_kerja', 'kode_unit')->ignore($id)],
                'nama_unit' => ['required', 'string', 'max:150'],
                'level'     => ['required', Rule::in(['Badan', 'Sekretariat', 'Bidang', 'Subbag_Subbid'])],
                'parent_id' => ['nullable', 'integer', 'exists:master_unit_kerja,id', $id ? Rule::notIn([$id]) : ''],
            ];
        }

        if ($tab === 'golongan') {
            return [
                'kategori_asn'  => ['required', Rule::in(['PNS', 'PPPK'])],
                'kode_golongan' => ['required', 'string', 'max:10'],
                'nama_pangkat'  => ['required', 'string', 'max:100'],
            ];
        }

        return [
            'nama_pola'           => ['required', 'string', 'max:100'],
            'jam_masuk'           => ['required', 'date_format:H:i'],
            'jam_pulang'          => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'hari_kerja_json'     => ['required', 'array', 'min:1'],
            'hari_kerja_json.*'   => [Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'target_jam_mingguan' => ['required', 'integer', 'min:1', 'max:80'],
        ];
    }
}