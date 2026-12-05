<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\RiwayatPelatihanJp;
use Illuminate\Support\Collection;

class PelatihanJpService
{
    /**
     * Tentukan target JP tahunan berdasarkan status ASN (PNS = 20 JP, PPPK = 24 JP)
     */
    public function getTargetJpTahunan(Pegawai $pegawai): int
    {
        $status = strtoupper($pegawai->status_kepegawaian ?? $pegawai->jenis_pegawai ?? 'PNS');
        return str_contains($status, 'PPPK') ? 24 : 20;
    }

    /**
     * Hitung Skor Dimensi Kompetensi IP ASN (Bobot Maksimal = 40 Poin)
     * Berdasarkan indikator BKN:
     * - Struktural: Diklat Kepemimpinan (15) + Diklat Fungsional (15) + Teknis >=20JP (5) + Seminar/Workshop (5) = 40
     * - Fungsional: Diklat JF (22.5) + Teknis >=20JP (10) + Seminar/Workshop (7.5) = 40
     * - Pelaksana / PPPK: Diklat Teknis >=20JP (22.5) + Seminar/Workshop (17.5) = 40
     */
    public function hitungSkorKompetensiIpAsn(Pegawai $pegawai, int $tahun): array
    {
        $targetJp = $this->getTargetJpTahunan($pegawai);

        $pelatihanTahunIni = RiwayatPelatihanJp::where('pegawai_id', $pegawai->id)
            ->where('tahun_pelatihan', $tahun)
            ->where('status_verifikasi', 'TERVERIFIKASI')
            ->get();

        $totalJpTerverifikasi = (float) $pelatihanTahunIni->sum('jumlah_jp');
        $persentaseTarget = $targetJp > 0 ? min(100, round(($totalJpTerverifikasi / $targetJp) * 100, 1)) : 0;

        // Cek kelengkapan jenis diklat sepanjang riwayat (atau tahun berjalan untuk seminar/teknis)
        $riwayatSah = RiwayatPelatihanJp::where('pegawai_id', $pegawai->id)
            ->where('status_verifikasi', 'TERVERIFIKASI')
            ->get();

        $hasStruktural = $riwayatSah->where('kategori_ip_asn', 'DIKLAT_STRUKTURAL')->isNotEmpty();
        $hasFungsional = $riwayatSah->where('kategori_ip_asn', 'DIKLAT_FUNGSIONAL')->isNotEmpty();
        $hasTeknis20Jp = $pelatihanTahunIni->where('kategori_ip_asn', 'DIKLAT_TEKNIS_20JP')->sum('jumlah_jp') >= 20
            || $riwayatSah->where('kategori_ip_asn', 'DIKLAT_TEKNIS_20JP')->isNotEmpty();
        $hasSeminar    = $pelatihanTahunIni->whereIn('kategori_ip_asn', ['SEMINAR_WORKSHOP', 'DIKLAT_TEKNIS_20JP'])->isNotEmpty();

        $jenisJabatan = strtoupper($pegawai->jabatanAktif->jenis_jabatan ?? 'PELAKSANA');
        $skorIpAsn = 0.0;

        if ($jenisJabatan === 'STRUKTURAL') {
            $skorIpAsn += $hasStruktural ? 15.0 : 0.0;
            $skorIpAsn += $hasFungsional ? 15.0 : 0.0;
            $skorIpAsn += $hasTeknis20Jp ? 5.0 : 0.0;
            $skorIpAsn += $hasSeminar ? 5.0 : 0.0;
        } elseif ($jenisJabatan === 'FUNGSIONAL') {
            $skorIpAsn += $hasFungsional ? 22.5 : 0.0;
            $skorIpAsn += $hasTeknis20Jp ? 10.0 : 0.0;
            $skorIpAsn += $hasSeminar ? 7.5 : 0.0;
        } else {
            // Pelaksana & PPPK
            $skorIpAsn += $hasTeknis20Jp ? 22.5 : 0.0;
            $skorIpAsn += $hasSeminar ? 17.5 : 0.0;
        }

        return [
            'target_jp'              => $targetJp,
            'total_jp_terverifikasi' => $totalJpTerverifikasi,
            'sisa_jp_kurang'         => max(0, $targetJp - $totalJpTerverifikasi),
            'persentase_target'      => $persentaseTarget,
            'terpenuhi'              => $totalJpTerverifikasi >= $targetJp,
            'skor_kompetensi_ip_asn' => round($skorIpAsn, 2),
            'maks_skor_ip_asn'       => 40.00,
        ];
    }

    /**
     * Rekapitulasi Pemenuhan 20 JP seluruh pegawai aktif untuk Dashboard Unit Kerja / BKD
     */
    public function getRekapUnitKerja(int $tahun, ?int $unitKerjaId = null): Collection
    {
        $query = Pegawai::with(['unitKerjaAktif', 'jabatanAktif'])
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap');

        if ($unitKerjaId) {
            $query->where('unit_kerja_aktif_id', $unitKerjaId);
        }

        return $query->get()->map(function ($pegawai) use ($tahun) {
            $analisa = $this->hitungSkorKompetensiIpAsn($pegawai, $tahun);
            $pegawai->analisa_jp = $analisa;
            return $pegawai;
        });
    }
}