<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPelatihanJp extends Model
{
    protected $table = 'riwayat_pelatihan_jp';

    protected $fillable = [
        'pegawai_id',
        'tahun_pelatihan',
        'kategori_ip_asn',
        'bentuk_pengembangan',
        'nama_kegiatan',
        'penyelenggara',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_jp',
        'nomor_sertifikat',
        'tanggal_sertifikat',
        'file_sertifikat_path',
        'status_verifikasi',
        'catatan_verifikasi',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected $casts = [
        'tahun_pelatihan'    => 'integer',
        'jumlah_jp'          => 'decimal:2',
        'tanggal_mulai'      => 'date',
        'tanggal_selesai'    => 'date',
        'tanggal_sertifikat' => 'date',
        'verified_at'        => 'datetime',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function getLabelKategoriIpAsnAttribute(): string
    {
        $map = [
            'DIKLAT_STRUKTURAL'  => 'Diklat Kepemimpinan / Struktural (PKP/PKA/PKN)',
            'DIKLAT_FUNGSIONAL'  => 'Diklat Jabatan Fungsional',
            'DIKLAT_TEKNIS_20JP' => 'Diklat Teknis (Minimal 20 JP)',
            'SEMINAR_WORKSHOP'   => 'Seminar / Workshop / Bimtek / Webinar / MOOC',
        ];
        return $map[$this->kategori_ip_asn] ?? $this->kategori_ip_asn;
    }

    public function getBadgeVerifikasiAttribute(): array
    {
        $map = [
            'MENUNGGU'      => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'TERVERIFIKASI' => ['label' => 'Terverifikasi (Sah JP)', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'DITOLAK'       => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'],
        ];
        return $map[$this->status_verifikasi] ?? ['label' => $this->status_verifikasi, 'class' => 'bg-slate-100 text-slate-700'];
    }
}