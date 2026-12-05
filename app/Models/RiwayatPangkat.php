<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class RiwayatPangkat extends Model
{
    protected $table = 'riwayat_pangkat';
    public $timestamps = false;

    protected $fillable = [
        'pegawai_id',
        'golongan_id',
        'jalur_kp',
        'jenjang_jf_saat_ini',
        'koefisien_tahunan',
        'ak_dasar_awal',
        'target_ak',
        'ak_terkumpul',
        'perlu_naik_jenjang',
        'status_formasi_jabatan',
        'status_ukom',
        'status_sk_jenjang',
        'nomor_sk_jenjang',
        'tanggal_sk_jenjang',
        'tmt_pangkat',
        'proyeksi_kp_berikutnya',
        'tanggal_periode_bkn_murni',
        'nomor_sk',
        'tgl_sk',
        'file_sk_path',
        'is_aktif',
    ];

    protected $casts = [
        'tgl_sk'                    => 'date',
        'tmt_pangkat'               => 'date',
        'proyeksi_kp_berikutnya'    => 'date',
        'tanggal_periode_bkn_murni' => 'date',
        'tanggal_sk_jenjang'        => 'date',
        'is_aktif'                  => 'boolean',
        'perlu_naik_jenjang'        => 'boolean',
        'status_formasi_jabatan'    => 'boolean',
        'status_ukom'               => 'boolean',
        'status_sk_jenjang'         => 'boolean',
        'koefisien_tahunan'         => 'decimal:3',
        'ak_dasar_awal'             => 'decimal:3',
        'target_ak'                 => 'decimal:3',
        'ak_terkumpul'              => 'decimal:3',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function golongan()
    {
        return $this->belongsTo(MasterGolongan::class, 'golongan_id');
    }

    public function riwayatPak()
    {
        return $this->hasMany(RiwayatPakFungsional::class, 'riwayat_pangkat_id')
                    ->orderByDesc('tahun_penilaian')
                    ->orderByDesc('bulan_selesai');
    }

    public function scopeMendekatiProyeksi($query, int $days = 90)
    {
        $limit = Carbon::today()->addDays($days);

        return $query->where('is_aktif', true)
                     ->whereNotNull('proyeksi_kp_berikutnya')
                     ->whereDate('proyeksi_kp_berikutnya', '<=', $limit);
    }

    public function getPersentaseAkAttribute(): float
    {
        $target = (float) $this->target_ak;
        if ($target <= 0) {
            return 100.0;
        }

        return min(100.0, round(((float) $this->ak_terkumpul / $target) * 100, 1));
    }

    public function getStatusKesiapanJfAttribute(): array
    {
        if ($this->jalur_kp !== 'FUNGSIONAL') {
            return [
                'kode'     => 'REGULER',
                'label'    => 'Jalur Reguler (+4 Thn)',
                'siap'     => true,
                'hambatan' => [],
            ];
        }

        $hambatan = [];
        $sisaAk = max(0, (float) $this->target_ak - (float) $this->ak_terkumpul);

        if ($sisaAk > 0) {
            $hambatan[] = 'Kurang ' . number_format($sisaAk, 3, ',', '.') . ' AK';
        }

        if ($this->perlu_naik_jenjang) {
            if (!$this->status_formasi_jabatan) {
                $hambatan[] = 'Formasi / Rumah Jabatan Belum Tersedia';
            }
            if (!$this->status_ukom) {
                $hambatan[] = 'Belum Lulus Uji Kompetensi';
            }
            if (!$this->status_sk_jenjang) {
                $hambatan[] = 'SK Kenaikan Jenjang Belum Terbit';
            }
        }

        if (empty($hambatan)) {
            return [
                'kode'     => 'SIAP_USUL',
                'label'    => 'Syarat Lengkap — Siap Usul KP',
                'siap'     => true,
                'hambatan' => [],
            ];
        }

        return [
            'kode'     => $sisaAk <= 0 ? 'TERTAHAN_SYARAT_JENJANG' : 'PROSES_KUMPUL_AK',
            'label'    => $sisaAk <= 0 ? 'AK Penuh (Tertahan Syarat Jenjang)' : 'Proses Pengumpulan AK',
            'siap'     => false,
            'hambatan' => $hambatan,
        ];
    }
}