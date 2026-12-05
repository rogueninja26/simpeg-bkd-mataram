<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class RiwayatTugasBelajar extends Model
{
    protected $table = 'riwayat_tugas_belajar';

    protected $fillable = [
        'pegawai_id',
        'riwayat_pangkat_id',
        'jenis_tubel',
        'sumber_biaya',
        'nama_sponsor_beasiswa',
        'jenjang_pendidikan',
        'program_studi',
        'institusi_pendidikan',
        'akreditasi_prodi',
        'nomor_sk_akreditasi',
        'is_linier_jabatan',
        'tanggal_mulai',
        'tanggal_selesai_rencana',
        'tanggal_lulus_aktual',
        'masa_ikatan_dinas_bulan',
        'nomor_sk_tubel',
        'tanggal_sk_tubel',
        'nomor_ijazah',
        'tanggal_ijazah',
        'nomor_pertek_pg_bkn',
        'tanggal_pertek_pg_bkn',
        'gelar_depan_baru',
        'gelar_belakang_baru',
        'is_klaim_ak_jf',
        'besaran_ak_diklaim',
        'riwayat_pak_fungsional_id',
        'status_tubel',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'is_linier_jabatan'      => 'boolean',
        'is_klaim_ak_jf'         => 'boolean',
        'besaran_ak_diklaim'     => 'decimal:2',
        'tanggal_mulai'          => 'date',
        'tanggal_selesai_rencana'=> 'date',
        'tanggal_lulus_aktual'   => 'date',
        'tanggal_sk_tubel'       => 'date',
        'tanggal_ijazah'         => 'date',
        'tanggal_pertek_pg_bkn'  => 'date',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function riwayatPangkat()
    {
        return $this->belongsTo(RiwayatPangkat::class, 'riwayat_pangkat_id');
    }

    public function pakFungsional()
    {
        return $this->belongsTo(RiwayatPakFungsional::class, 'riwayat_pak_fungsional_id');
    }

    public function getLabelJenisTubelAttribute(): string
    {
        $map = [
            'DIBEBASKAN'          => 'Tugas Belajar (Dibebaskan dari Jabatan)',
            'TIDAK_DIBEBASKAN'    => 'Tugas Belajar (Tidak Dibebaskan / Mandiri)',
            'IZIN_KULIAH_MANDIRI' => 'Izin Kuliah Luar Jam Dinas (PPPK)',
        ];
        return $map[$this->jenis_tubel] ?? $this->jenis_tubel;
    }

    public function getBadgeStatusAttribute(): array
    {
        $map = [
            'DIAJUKAN'          => ['label' => 'Menunggu Persetujuan', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'DISETUJUI'         => ['label' => 'SK Tubel Terbit', 'class' => 'bg-sky-100 text-sky-800 border-sky-200'],
            'AKTIF_KULIAH'      => ['label' => 'Sedang Menempuh Studi', 'class' => 'bg-indigo-100 text-indigo-800 border-indigo-200'],
            'LULUS_MENUNGGU_PG' => ['label' => 'Lulus - Proses PG BKN', 'class' => 'bg-purple-100 text-purple-800 border-purple-200'],
            'SELESAI_PG'        => ['label' => 'Selesai & Gelar Tercantum', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'DITOLAK'           => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'],
            'DIBATALKAN'        => ['label' => 'Dibatalkan', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        ];
        return $map[$this->status_tubel] ?? ['label' => $this->status_tubel, 'class' => 'bg-slate-100 text-slate-700'];
    }

    public function getDurasiStudiBulanAttribute(): int
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai_rencana) {
            return 0;
        }
        return max(1, $this->tanggal_mulai->diffInMonths($this->tanggal_selesai_rencana));
    }

    public function getSyaratAkreditasiTerpenuhiAttribute(): bool
    {
        return in_array($this->akreditasi_prodi, ['UNGGUL', 'A', 'BAIK_SEKALI', 'B']);
    }
}