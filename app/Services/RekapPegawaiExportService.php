<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapPegawaiExportService
{
    /**
     * Bangun objek Spreadsheet 4-sheet sesuai format Rekonsiliasi Data Kepegawaian BKD Kota Mataram.
     */
    public function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('SIMPEG BKD Kota Mataram')
            ->setLastModifiedBy('SIMPEG BKD Kota Mataram')
            ->setTitle('Rekap Master Data Kepegawaian BKD Kota Mataram')
            ->setSubject('Rekonsiliasi Data Kepegawaian');

        $spreadsheet->getDefaultStyle()->getFont()
            ->setName('Arial')
            ->setSize(10);

        $bulanTahun = $this->formatBulanTahunIndonesia(now());
        $data = $this->fetchDataset();

        // Sheet 1: PNS (mencakup PNS & CPNS)
        $sheet1 = $spreadsheet->getActiveSheet();
        $this->buildSheetAsn(
            $sheet1,
            'PNS',
            '1. FORMAT PENGISIAN DATA PNS',
            $bulanTahun,
            $data['pns'],
            'UNIT KERJA'
        );

        // Sheet 2: PPPK (PPPK_PENUH)
        $sheet2 = $spreadsheet->createSheet();
        $this->buildSheetAsn(
            $sheet2,
            'PPPK',
            '2. FORMAT PENGISIAN DATA PPPK',
            $bulanTahun,
            $data['pppk_penuh'],
            'UNIT ESELON II'
        );

        // Sheet 3: P3K PARUH WAKTU (PPPK_PARUH)
        $sheet3 = $spreadsheet->createSheet();
        $this->buildSheetNonAsnMerged(
            $sheet3,
            'P3K PARUH WAKTU',
            '3. FORMAT PENGISIAN DATA PPPK PARUH WAKTU',
            $bulanTahun,
            $data['pppk_paruh'],
            true // Gunakan NIP + Jabatan
        );

        // Sheet 4: Non ASN diluar Paruh Waktu (KONTRAK / TPK)
        $sheet4 = $spreadsheet->createSheet();
        $this->buildSheetNonAsnMerged(
            $sheet4,
            'Non ASN diluar Paruh Waktu',
            '4. FORMAT PENGISIAN DATA NON ASN DILUAR PARUH WAKTU',
            $bulanTahun,
            $data['kontrak'],
            false // Gunakan Kategori Non ASN
        );

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Ambil seluruh dataset pegawai aktif beserta relasi pendukung secara aman.
     */
    private function fetchDataset(): array
    {
        $hasStatusKawin   = Schema::hasColumn('pegawai', 'status_perkawinan');
        $hasKategoriNon   = Schema::hasColumn('pegawai', 'kategori_non_asn');
        $hasSumberBiaya   = Schema::hasColumn('pegawai', 'sumber_pembiayaan');
        $hasPendJenjang   = Schema::hasColumn('pegawai', 'pendidikan_terakhir_jenjang');
        $hasPendJurusan   = Schema::hasColumn('pegawai', 'pendidikan_terakhir_jurusan');
        $hasUnitParent    = Schema::hasColumn('master_unit_kerja', 'parent_id');
        $hasEselonUnit    = Schema::hasColumn('master_unit_kerja', 'eselon');

        $query = DB::table('pegawai as p')
            ->leftJoin('master_unit_kerja as u', 'p.unit_kerja_aktif_id', '=', 'u.id')
            ->leftJoin('master_jabatan as j', 'p.jabatan_aktif_id', '=', 'j.id');

        if ($hasUnitParent) {
            $query->leftJoin('master_unit_kerja as up', 'u.parent_id', '=', 'up.id');
        }

        $selects = [
            'p.id',
            'p.nomor_induk',
            'p.nik',
            'p.nama_lengkap',
            'p.gelar_depan',
            'p.gelar_belakang',
            'p.tempat_lahir',
            'p.tgl_lahir',
            'p.tmt_awal_masuk',
            DB::raw('CAST(p.status_kepegawaian AS TEXT) AS status_teks'),
            DB::raw('CAST(p.jenis_kelamin AS TEXT) AS jk_teks'),
            'u.nama_unit',
            'j.nama_jabatan',
            'j.kelas_jabatan',
        ];

        $selects[] = $hasKategoriNon
            ? 'p.kategori_non_asn'
            : DB::raw("'Teknis' AS kategori_non_asn");

        $selects[] = $hasSumberBiaya
            ? 'p.sumber_pembiayaan'
            : DB::raw("'APBD' AS sumber_pembiayaan");

        $selects[] = $hasPendJenjang
            ? 'p.pendidikan_terakhir_jenjang'
            : DB::raw('NULL AS pendidikan_terakhir_jenjang');

        $selects[] = $hasPendJurusan
            ? 'p.pendidikan_terakhir_jurusan'
            : DB::raw('NULL AS pendidikan_terakhir_jurusan');

        $selects[] = $hasStatusKawin
            ? DB::raw('CAST(p.status_perkawinan AS TEXT) AS status_kawin_teks')
            : DB::raw('NULL AS status_kawin_teks');

        $selects[] = $hasUnitParent
            ? 'up.nama_unit AS nama_unit_atasan'
            : DB::raw('NULL AS nama_unit_atasan');

        $selects[] = $hasEselonUnit
            ? 'u.eselon AS eselon_unit'
            : DB::raw('NULL AS eselon_unit');

        $pegawaiAll = $query
            ->select($selects)
            ->where('p.is_aktif', true)
            ->whereNull('p.deleted_at')
            ->orderBy('p.nama_lengkap', 'asc')
            ->get();

        // Map Pendidikan Terakhir dari tabel riwayat_pendidikan
        $pendidikanMap = collect();
        if (Schema::hasTable('riwayat_pendidikan')) {
            $pendQuery = DB::table('riwayat_pendidikan');
            if (Schema::hasColumn('riwayat_pendidikan', 'deleted_at')) {
                $pendQuery->whereNull('deleted_at');
            }
            if (Schema::hasColumn('riwayat_pendidikan', 'is_pendidikan_terakhir')) {
                $pendQuery->where('is_pendidikan_terakhir', true);
            }
            $pendidikanMap = $pendQuery->get()->keyBy('pegawai_id');
        }

        // Map Golongan Terakhir dari tabel riwayat_pangkat + master_golongan
        $golonganMap = $this->fetchGolonganTerakhirMap();

        // Map Status Perkawinan dari tabel keluarga (Suami/Istri) jika kolom status_perkawinan belum ada
        $pasanganMap = collect();
        if (!$hasStatusKawin && Schema::hasTable('keluarga')) {
            $pasanganMap = DB::table('keluarga')
                ->whereIn(DB::raw('LOWER(CAST(hubungan AS TEXT))'), ['suami', 'istri'])
                ->pluck('pegawai_id')
                ->flip();
        }

        // Map SK Kontrak Pertama dari tabel riwayat_kontrak_kerja
        $kontrakPertamaMap = $this->fetchKontrakPertamaMap();

        // Map Atasan Langsung dari tabel pegawai_hierarki_atasan
        $atasanLangsungMap = $this->fetchAtasanLangsungMap();

        // Perkaya setiap record pegawai
        $enriched = $pegawaiAll->map(function ($p) use (
            $pendidikanMap,
            $golonganMap,
            $pasanganMap,
            $kontrakPertamaMap,
            $atasanLangsungMap,
            $hasStatusKawin
        ) {
            // 1. Nama Lengkap dengan Gelar
            $p->nama_gelar = $this->formatNamaDenganGelar($p->gelar_depan, $p->nama_lengkap, $p->gelar_belakang);

            // 2. Pendidikan Terakhir
            $jenjang = $p->pendidikan_terakhir_jenjang;
            $jurusan = $p->pendidikan_terakhir_jurusan;
            if (empty($jenjang) && $pendidikanMap->has($p->id)) {
                $rp = $pendidikanMap->get($p->id);
                $jenjang = $rp->jenjang ?? '';
                $jurusan = $rp->jurusan_prodi ?? '';
            }
            $p->pendidikan_lengkap = trim(($jenjang ?? '') . (!empty($jurusan) ? ' ' . $jurusan : ''));

            // 3. Golongan
            $p->golongan_kode = $golonganMap->get($p->id, '-');

            // 4. Status Perkawinan
            if ($hasStatusKawin && !empty($p->status_kawin_teks)) {
                $p->status_kawin_label = $p->status_kawin_teks;
            } else {
                $p->status_kawin_label = $pasanganMap->has($p->id) ? 'Kawin' : 'Belum Kawin';
            }

            // 5. Unit Eselon Atasan Langsung
            $p->unit_atasan_langsung = $atasanLangsungMap->get($p->id)
                ?: ($p->nama_unit_atasan ?: ($p->nama_unit ?: '-'));

            // 6. Keputusan Pengangkatan Pertama (Sheet 3 & 4)
            $kontrak  = $kontrakPertamaMap->get($p->id);
            $tmtRaw   = $kontrak->tmt_pertama ?? $p->tmt_awal_masuk;
            $tglSkRaw = $kontrak->tgl_sk_pertama ?? null;

            $p->sk_tmt     = $this->formatTanggalIndonesia($tmtRaw);
            $p->sk_nomor   = $kontrak->nomor_sk_pertama ?? '-';
            $p->sk_tgl     = $this->formatTanggalIndonesia($tglSkRaw);
            $p->sk_pejabat = $kontrak->pejabat_pertama
                ?? ($p->status_teks === 'PPPK_PARUH' ? 'Wali Kota Mataram' : 'Kepala BKD Kota Mataram');

            return $p;
        });

        return [
            'pns'        => $enriched->filter(fn($p) => in_array($p->status_teks, ['PNS', 'CPNS']))->values(),
            'pppk_penuh' => $enriched->filter(fn($p) => $p->status_teks === 'PPPK_PENUH')->values(),
            'pppk_paruh' => $enriched->filter(fn($p) => $p->status_teks === 'PPPK_PARUH')->values(),
            'kontrak'    => $enriched->filter(fn($p) => $p->status_teks === 'KONTRAK')->values(),
        ];
    }

    private function fetchGolonganTerakhirMap(): Collection
    {
        if (!Schema::hasTable('riwayat_pangkat') || !Schema::hasTable('master_golongan')) {
            return collect();
        }

        $golCol = Schema::hasColumn('master_golongan', 'kode_golongan')
            ? 'kode_golongan'
            : (Schema::hasColumn('master_golongan', 'golongan') ? 'golongan' : 'nama_golongan');

        $query = DB::table('riwayat_pangkat as rp')
            ->join('master_golongan as mg', 'rp.golongan_id', '=', 'mg.id')
            ->select('rp.pegawai_id', "mg.{$golCol} as kode_gol");

        if (Schema::hasColumn('riwayat_pangkat', 'is_aktif')) {
            $query->where('rp.is_aktif', true);
        }

        if (Schema::hasColumn('riwayat_pangkat', 'tmt_pangkat')) {
            $query->orderByDesc('rp.tmt_pangkat');
        }

        return $query->get()
            ->unique('pegawai_id')
            ->pluck('kode_gol', 'pegawai_id');
    }

    private function fetchKontrakPertamaMap(): Collection
    {
        if (!Schema::hasTable('riwayat_kontrak_kerja')) {
            return collect();
        }

        $cols = Schema::getColumnListing('riwayat_kontrak_kerja');

        $tmtCol = in_array('tgl_mulai_kontrak', $cols) ? 'tgl_mulai_kontrak'
            : (in_array('tmt_kontrak', $cols) ? 'tmt_kontrak' : null);

        $nomorCol = in_array('nomor_kontrak', $cols) ? 'nomor_kontrak'
            : (in_array('nomor_sk', $cols) ? 'nomor_sk' : null);

        $tglSkCol = in_array('tgl_kontrak', $cols) ? 'tgl_kontrak'
            : (in_array('tanggal_sk', $cols) ? 'tanggal_sk' : (in_array('tgl_sk', $cols) ? 'tgl_sk' : null));

        $pejabatCol = in_array('pejabat_penetap', $cols) ? 'pejabat_penetap'
            : (in_array('pejabat_pengangkat', $cols) ? 'pejabat_pengangkat' : null);

        $query = DB::table('riwayat_kontrak_kerja')->select([
            'pegawai_id',
            $tmtCol ? "{$tmtCol} as tmt_pertama" : DB::raw('NULL as tmt_pertama'),
            $nomorCol ? "{$nomorCol} as nomor_sk_pertama" : DB::raw('NULL as nomor_sk_pertama'),
            $tglSkCol ? "{$tglSkCol} as tgl_sk_pertama" : DB::raw('NULL as tgl_sk_pertama'),
            $pejabatCol ? "{$pejabatCol} as pejabat_pertama" : DB::raw('NULL as pejabat_pertama'),
        ]);

        if ($tmtCol) {
            $query->orderBy($tmtCol, 'asc');
        } else {
            $query->orderBy('id', 'asc');
        }

        return $query->get()
            ->unique('pegawai_id')
            ->keyBy('pegawai_id');
    }

    private function fetchAtasanLangsungMap(): Collection
    {
        if (!Schema::hasTable('pegawai_hierarki_atasan')) {
            return collect();
        }

        $cols = Schema::getColumnListing('pegawai_hierarki_atasan');
        $kandidatKolom = [
            'atasan_langsung_id',
            'atasan_id',
            'pejabat_atasan_id',
            'atasan_pegawai_id',
            'penilai_id',
        ];

        $atasanCol = null;
        foreach ($kandidatKolom as $kandidat) {
            if (in_array($kandidat, $cols)) {
                $atasanCol = $kandidat;
                break;
            }
        }

        if (!$atasanCol || !in_array('pegawai_id', $cols)) {
            return collect();
        }

        $query = DB::table('pegawai_hierarki_atasan as pha')
            ->join('pegawai as atasan', "pha.{$atasanCol}", '=', 'atasan.id')
            ->leftJoin('master_jabatan as ja', 'atasan.jabatan_aktif_id', '=', 'ja.id')
            ->leftJoin('master_unit_kerja as ua', 'atasan.unit_kerja_aktif_id', '=', 'ua.id')
            ->select(
                'pha.pegawai_id',
                DB::raw("COALESCE(ja.nama_jabatan, ua.nama_unit) as unit_atasan")
            );

        if (in_array('is_aktif', $cols)) {
            $query->where('pha.is_aktif', true);
        }

        return $query->get()
            ->unique('pegawai_id')
            ->pluck('unit_atasan', 'pegawai_id');
    }

    /**
     * Render Sheet 1 (PNS) & Sheet 2 (PPPK) - Header 1 Baris di Baris 7.
     */
    private function buildSheetAsn(
        Worksheet $sheet,
        string $sheetTitle,
        string $subJudulFormat,
        string $bulanTahun,
        Collection $rows,
        string $lastColumnHeader
    ): void {
        $sheet->setTitle($sheetTitle);
        $this->configurePageSetup($sheet, 'K');

        $this->writeTitleBlock($sheet, 'K', $bulanTahun, $subJudulFormat);

        $headers = [
            'A7' => 'NO',
            'B7' => 'NIP',
            'C7' => 'NIK',
            'D7' => 'NAMA LENGKAP',
            'E7' => "STATUS\n(Kawin/Belum Kawin/Janda/Duda)",
            'F7' => 'JABATAN',
            'G7' => 'GOL',
            'H7' => 'PENDIDIKAN',
            'I7' => 'KELAS JABATAN',
            'J7' => 'UNIT ESELON ATASAN LANGSUNG',
            'K7' => $lastColumnHeader,
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getRowDimension(7)->setRowHeight(34);
        $this->applyHeaderStyle($sheet, 'A7:K7');

        $rowNum = 8;
        if ($rows->isEmpty()) {
            $sheet->mergeCells("A{$rowNum}:K{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'Belum ada data pegawai aktif untuk kategori ini.');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowNum}")->getFont()->setItalic(true);
            $this->applyDataBorder($sheet, "A{$rowNum}:K{$rowNum}");
            $rowNum++;
        } else {
            foreach ($rows as $idx => $p) {
                $sheet->setCellValue("A{$rowNum}", $idx + 1);
                $sheet->setCellValueExplicit("B{$rowNum}", (string) ($p->nomor_induk ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$rowNum}", (string) ($p->nik ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("D{$rowNum}", $p->nama_gelar);
                $sheet->setCellValue("E{$rowNum}", $p->status_kawin_label);
                $sheet->setCellValue("F{$rowNum}", $p->nama_jabatan ?? '-');
                $sheet->setCellValue("G{$rowNum}", $p->golongan_kode);
                $sheet->setCellValue("H{$rowNum}", $p->pendidikan_lengkap ?: '-');
                $sheet->setCellValue("I{$rowNum}", $p->kelas_jabatan ?? '-');
                $sheet->setCellValue("J{$rowNum}", $p->unit_atasan_langsung);
                $sheet->setCellValue(
                    "K{$rowNum}",
                    $lastColumnHeader === 'UNIT ESELON II'
                        ? 'Badan Keuangan Daerah Kota Mataram'
                        : ($p->nama_unit ?? 'Badan Keuangan Daerah Kota Mataram')
                );

                $sheet->getRowDimension($rowNum)->setRowHeight(22);
                $rowNum++;
            }

            $lastDataRow = $rowNum - 1;
            $this->applyDataBorder($sheet, "A8:K{$lastDataRow}");
            $sheet->getStyle("A8:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E8:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G8:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I8:I{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A8:K{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("D8:D{$lastDataRow}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("F8:F{$lastDataRow}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("J8:K{$lastDataRow}")->getAlignment()->setWrapText(true);
        }

        $widths = [
            'A' => 6,
            'B' => 22,
            'C' => 20,
            'D' => 32,
            'E' => 24,
            'F' => 34,
            'G' => 10,
            'H' => 26,
            'I' => 15,
            'J' => 32,
            'K' => 32,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A8');
    }

    /**
     * Render Sheet 3 (P3K PARUH WAKTU) & Sheet 4 (Non ASN diluar Paruh Waktu) - Merged Header Baris 7-8.
     */
    private function buildSheetNonAsnMerged(
        Worksheet $sheet,
        string $sheetTitle,
        string $subJudulFormat,
        string $bulanTahun,
        Collection $rows,
        bool $isPppkParuh
    ): void {
        $sheet->setTitle($sheetTitle);
        $lastCol = $isPppkParuh ? 'N' : 'M';
        $this->configurePageSetup($sheet, $lastCol);

        $this->writeTitleBlock($sheet, $lastCol, $bulanTahun, $subJudulFormat);

        if ($isPppkParuh) {
            $singleHeaders = [
                'A' => 'NO',
                'B' => 'NIK',
                'C' => 'NIP',
                'D' => 'JABATAN',
                'E' => 'NAMA LENGKAP',
                'F' => 'TEMPAT LAHIR',
                'G' => 'TANGGAL LAHIR',
                'H' => 'JK',
                'I' => 'PENDIDIKAN',
                'N' => 'KETERANGAN SUMBER PEMBIAYAAN',
            ];

            foreach ($singleHeaders as $col => $label) {
                $sheet->mergeCells("{$col}7:{$col}8");
                $sheet->setCellValue("{$col}7", $label);
            }

            $sheet->mergeCells('J7:M7');
            $sheet->setCellValue('J7', 'KEPUTUSAN PENGANGKATAN PERTAMA');
            $sheet->setCellValue('J8', 'TMT');
            $sheet->setCellValue('K8', 'NOMOR');
            $sheet->setCellValue('L8', 'TGL');
            $sheet->setCellValue('M8', 'PEJABAT YG MENGANGKAT');
        } else {
            $singleHeaders = [
                'A' => 'NO',
                'B' => 'NIK',
                'C' => 'KATEGORI',
                'D' => 'NAMA LENGKAP',
                'E' => 'TEMPAT LAHIR',
                'F' => 'TANGGAL LAHIR',
                'G' => 'JK',
                'H' => 'PENDIDIKAN',
                'M' => 'KETERANGAN SUMBER PEMBIAYAAN',
            ];

            foreach ($singleHeaders as $col => $label) {
                $sheet->mergeCells("{$col}7:{$col}8");
                $sheet->setCellValue("{$col}7", $label);
            }

            $sheet->mergeCells('I7:L7');
            $sheet->setCellValue('I7', 'KEPUTUSAN PENGANGKATAN PERTAMA');
            $sheet->setCellValue('I8', 'TMT');
            $sheet->setCellValue('J8', 'NOMOR');
            $sheet->setCellValue('K8', 'TGL');
            $sheet->setCellValue('L8', 'PEJABAT YG MENGANGKAT');
        }

        $sheet->getRowDimension(7)->setRowHeight(24);
        $sheet->getRowDimension(8)->setRowHeight(24);
        $this->applyHeaderStyle($sheet, "A7:{$lastCol}8");

        $rowNum = 9;
        if ($rows->isEmpty()) {
            $sheet->mergeCells("A{$rowNum}:{$lastCol}{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'Belum ada data pegawai aktif untuk kategori ini.');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowNum}")->getFont()->setItalic(true);
            $this->applyDataBorder($sheet, "A{$rowNum}:{$lastCol}{$rowNum}");
            $rowNum++;
        } else {
            foreach ($rows as $idx => $p) {
                $tglLahirFmt = $this->formatTanggalIndonesia($p->tgl_lahir);

                if ($isPppkParuh) {
                    $sheet->setCellValue("A{$rowNum}", $idx + 1);
                    $sheet->setCellValueExplicit("B{$rowNum}", (string) ($p->nik ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$rowNum}", (string) ($p->nomor_induk ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("D{$rowNum}", $p->nama_jabatan ?? '-');
                    $sheet->setCellValue("E{$rowNum}", $p->nama_gelar);
                    $sheet->setCellValue("F{$rowNum}", $p->tempat_lahir ?? '-');
                    $sheet->setCellValue("G{$rowNum}", $tglLahirFmt);
                    $sheet->setCellValue("H{$rowNum}", $p->jk_teks ?? '-');
                    $sheet->setCellValue("I{$rowNum}", $p->pendidikan_lengkap ?: '-');
                    $sheet->setCellValue("J{$rowNum}", $p->sk_tmt);
                    $sheet->setCellValueExplicit("K{$rowNum}", (string) $p->sk_nomor, DataType::TYPE_STRING);
                    $sheet->setCellValue("L{$rowNum}", $p->sk_tgl);
                    $sheet->setCellValue("M{$rowNum}", $p->sk_pejabat);
                    $sheet->setCellValue("N{$rowNum}", $p->sumber_pembiayaan ?: 'APBD');
                } else {
                    $sheet->setCellValue("A{$rowNum}", $idx + 1);
                    $sheet->setCellValueExplicit("B{$rowNum}", (string) ($p->nik ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("C{$rowNum}", $p->kategori_non_asn ?? 'Teknis');
                    $sheet->setCellValue("D{$rowNum}", $p->nama_gelar);
                    $sheet->setCellValue("E{$rowNum}", $p->tempat_lahir ?? '-');
                    $sheet->setCellValue("F{$rowNum}", $tglLahirFmt);
                    $sheet->setCellValue("G{$rowNum}", $p->jk_teks ?? '-');
                    $sheet->setCellValue("H{$rowNum}", $p->pendidikan_lengkap ?: '-');
                    $sheet->setCellValue("I{$rowNum}", $p->sk_tmt);
                    $sheet->setCellValueExplicit("J{$rowNum}", (string) $p->sk_nomor, DataType::TYPE_STRING);
                    $sheet->setCellValue("K{$rowNum}", $p->sk_tgl);
                    $sheet->setCellValue("L{$rowNum}", $p->sk_pejabat);
                    $sheet->setCellValue("M{$rowNum}", $p->sumber_pembiayaan ?: 'APBD');
                }

                $sheet->getRowDimension($rowNum)->setRowHeight(22);
                $rowNum++;
            }

            $lastDataRow = $rowNum - 1;
            $this->applyDataBorder($sheet, "A9:{$lastCol}{$lastDataRow}");
            $sheet->getStyle("A9:{$lastCol}{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            if ($isPppkParuh) {
                $sheet->getStyle("A9:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G9:H{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("J9:L{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("N9:N{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D9:E{$lastDataRow}")->getAlignment()->setWrapText(true);
            } else {
                $sheet->getStyle("A9:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F9:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I9:K{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("M9:M{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D9:D{$lastDataRow}")->getAlignment()->setWrapText(true);
            }
        }

        $widths = $isPppkParuh
            ? [
                'A' => 6,
                'B' => 20,
                'C' => 22,
                'D' => 30,
                'E' => 32,
                'F' => 18,
                'G' => 16,
                'H' => 7,
                'I' => 25,
                'J' => 15,
                'K' => 24,
                'L' => 15,
                'M' => 26,
                'N' => 24,
            ]
            : [
                'A' => 6,
                'B' => 20,
                'C' => 16,
                'D' => 32,
                'E' => 18,
                'F' => 16,
                'G' => 7,
                'H' => 25,
                'I' => 15,
                'J' => 24,
                'K' => 15,
                'L' => 26,
                'M' => 24,
            ];

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A9');
    }

    /**
     * Header Kop Judul Standar BKD Kota Mataram (Baris 1-5).
     */
    private function writeTitleBlock(Worksheet $sheet, string $lastCol, string $bulanTahun, string $subJudulFormat): void
    {
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'BADAN KEUANGAN DAERAH KOTA MATARAM');

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'FORMAT DATA PENGISIAN DATA PEGAWAI');

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', 'KEADAAN BULAN ' . strtoupper($bulanTahun));

        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->setCellValue('A5', $subJudulFormat);

        $sheet->getStyle('A1:A3')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle('A5')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(18);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(10);
        $sheet->getRowDimension(5)->setRowHeight(18);
        $sheet->getRowDimension(6)->setRowHeight(8);
    }

    private function applyHeaderStyle(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 9,
                'color' => ['rgb' => '0F172A'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2E8F0'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '334155'],
                ],
            ],
        ]);
    }

    private function applyDataBorder(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'size' => 9,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '64748B'],
                ],
            ],
        ]);
    }

    private function configurePageSetup(Worksheet $sheet, string $lastCol): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
    }

    private function formatNamaDenganGelar(?string $depan, string $nama, ?string $belakang): string
    {
        $prefix = filled($depan) ? trim($depan) . ' ' : '';
        $suffix = filled($belakang) ? ', ' . trim($belakang) : '';
        return trim($prefix . trim($nama) . $suffix);
    }

    private function formatTanggalIndonesia($tanggal): string
    {
        if (empty($tanggal)) {
            return '-';
        }
        try {
            return Carbon::parse($tanggal)->format('d-m-Y');
        } catch (\Exception $e) {
            return (string) $tanggal;
        }
    }

    private function formatBulanTahunIndonesia(Carbon $date): string
    {
        $bulanMap = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return ($bulanMap[(int) $date->format('n')] ?? $date->format('F')) . ' ' . $date->format('Y');
    }
}