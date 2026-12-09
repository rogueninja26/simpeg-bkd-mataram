<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RiwayatPendidikan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'riwayat_pendidikan';

    protected $fillable = [
        'pegawai_id',
        'jenjang',
        'nama_institusi',
        'jurusan_prodi',
        'nomor_ijazah',
        'tanggal_ijazah',
        'tahun_lulus',
        'gelar_depan',
        'gelar_belakang',
        'file_ijazah_path',
        'file_transkrip_path',
        'is_pendidikan_terakhir',
        'status_verifikasi',
        'catatan_verifikasi',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_ijazah'         => 'date',
        'tahun_lulus'            => 'integer',
        'is_pendidikan_terakhir' => 'boolean',
        'verified_at'            => 'datetime',
    ];

    // Urutan bobot jenjang standar BKN
    public const BOBOT_JENJANG = [
        'SD'      => 1,
        'SMP'     => 2,
        'SMA/SMK' => 3,
        'D-I'     => 4,
        'D-II'    => 5,
        'D-III'   => 6,
        'D-IV'    => 7,
        'S-1'     => 8,
        'S-2'     => 9,
        'S-3'     => 10,
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Label ringkas, misal: "S-1 Teknik Informatika (Universitas Bumigora, 2016)"
     */
    public function getLabelLengkapAttribute()
    {
        $jurusan = $this->jurusan_prodi ? ' ' . $this->jurusan_prodi : '';
        return sprintf('%s%s (%s, %s)', $this->jenjang, $jurusan, $this->nama_institusi, $this->tahun_lulus);
    }

    protected static function booted()
    {
        static::saved(function (RiwayatPendidikan $riwayat) {
            // Jika ditandai sebagai pendidikan terakhir & terverifikasi, reset flag pada record lain milik pegawai ini
            if ($riwayat->is_pendidikan_terakhir && $riwayat->status_verifikasi === 'Terverifikasi') {
                static::where('pegawai_id', $riwayat->pegawai_id)
                    ->where('id', '!=', $riwayat->id)
                    ->where('is_pendidikan_terakhir', true)
                    ->update(['is_pendidikan_terakhir' => false]);

                $riwayat->pegawai()->update([
                    'pendidikan_terakhir_jenjang'   => $riwayat->jenjang,
                    'pendidikan_terakhir_jurusan'   => $riwayat->jurusan_prodi,
                    'pendidikan_terakhir_institusi' => $riwayat->nama_institusi,
                    'tahun_lulus_terakhir'          => $riwayat->tahun_lulus,
                ]);
            }
        });

        static::deleted(function (RiwayatPendidikan $riwayat) {
            if ($riwayat->is_pendidikan_terakhir && $riwayat->pegawai) {
                $riwayat->pegawai->syncPendidikanTerakhir();
            }
        });
    }
}