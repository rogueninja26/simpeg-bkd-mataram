<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildDashboardData($request);

        return view('dashboard.index', $data);
    }

    public function exportBezetting(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()->route('dashboard', $request->only(['unit_id', 'horizon']))
                ->withErrors(['password' => 'Silakan klik tombol Ekspor CSV / Excel dan masukkan password akun untuk otorisasi tanda tangan elektronik.']);
        }

        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'Password akun wajib diisi untuk menandatangani & mengekspor Matriks Bezetting.',
        ]);

        $user = auth()->user();
        $hashedPassword = $user->password ?? $user->password_hash ?? '';
        if (!Hash::check($request->password, $hashedPassword)) {
            return back()->withErrors(['password' => 'Password akun tidak sesuai. Ekspor Matriks Bezetting dibatalkan.']);
        }

        $data = $this->buildDashboardData($request);
        $tteMeta = $this->buildPersonalTteMetadata($user, $data);

        $rows = $data['bezettingUnit'];
        $horizonTahun = (int) $data['horizonTahun'];
        $unitAktif = $data['unitAktif'];

        $filenameParts = ['matriks-bezetting', 'bkd-mataram', "proyeksi-{$horizonTahun}th"];
        if ($unitAktif && !empty($unitAktif->nama_unit)) {
            $slugUnit = preg_replace('/[^a-z0-9]+/', '-', strtolower($unitAktif->nama_unit));
            $filenameParts[] = trim($slugUnit, '-');
        }
        $filenameParts[] = $tteMeta['waktu_wita']->format('Y-m-d');
        $filename = implode('-', $filenameParts) . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ];

        return response()->streamDownload(function () use ($rows, $horizonTahun, $unitAktif, $tteMeta) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar karakter dan angka terbaca baik di Excel
            fwrite($handle, "\xEF\xBB\xBF");

            $delimiter = ';';

            // Header ringkas tanpa duplikasi pencetak
            fputcsv($handle, ['MATRIKS BEZETTING, SELISIH ABK (+/-) & PROYEKSI SDM BKD KOTA MATARAM'], $delimiter);
            fputcsv($handle, [
                'Unit Filter',
                $unitAktif ? ($unitAktif->nama_unit ?? '-') : 'Semua Unit / Rekap BKD',
                'Horizon Proyeksi',
                $horizonTahun . ' Tahun',
                'Tanggal Cetak (WITA)',
                $tteMeta['waktu_wita_teks'],
            ], $delimiter);
            fputcsv($handle, [], $delimiter);

            fputcsv($handle, [
                'No',
                'Kode Unit',
                'Unit Kerja / Bidang / Subbidang',
                'Level',
                'PNS',
                'PPPK Penuh',
                'PPPK Paruh',
                'Non-ASN / Kontrak',
                'Eksisting (B)',
                'ABK (K)',
                'Selisih (+/-)',
                "BUP & Kontrak ({$horizonTahun} Thn)",
                'Status Formasi',
            ], $delimiter);

            $sumPns = 0;
            $sumPppkPenuh = 0;
            $sumPppkParuh = 0;
            $sumKontrak = 0;
            $sumTotal = 0;
            $sumKebutuhan = 0;
            $hasAnyAbk = false;
            $sumProyeksiKeluar = 0;

            $no = 1;
            foreach ($rows as $item) {
                $namaUnit = (!empty($item['is_sub']) ? '  -> ' : '') . ($item['nama'] ?? '-');
                $kebutuhanTeks = !is_null($item['kebutuhan']) ? (int) $item['kebutuhan'] : '-';
                $selisihTeks = !is_null($item['selisih'])
                    ? (($item['selisih'] > 0) ? '+' . (int) $item['selisih'] : (string) (int) $item['selisih'])
                    : '-';

                fputcsv($handle, [
                    $no++,
                    $item['kode_unit'] ?? '-',
                    $namaUnit,
                    $item['level'] ?? '-',
                    (int) ($item['pns'] ?? 0),
                    (int) ($item['pppk_penuh'] ?? 0),
                    (int) ($item['pppk_paruh'] ?? 0),
                    (int) ($item['kontrak'] ?? 0),
                    (int) ($item['total'] ?? 0),
                    $kebutuhanTeks,
                    $selisihTeks,
                    (int) ($item['proyeksi_keluar'] ?? 0),
                    $item['status_label'] ?? '-',
                ], $delimiter);

                $sumPns += (int) ($item['pns'] ?? 0);
                $sumPppkPenuh += (int) ($item['pppk_penuh'] ?? 0);
                $sumPppkParuh += (int) ($item['pppk_paruh'] ?? 0);
                $sumKontrak += (int) ($item['kontrak'] ?? 0);
                $sumTotal += (int) ($item['total'] ?? 0);
                $sumProyeksiKeluar += (int) ($item['proyeksi_keluar'] ?? 0);

                if (!is_null($item['kebutuhan'])) {
                    $hasAnyAbk = true;
                    $sumKebutuhan += (int) $item['kebutuhan'];
                }
            }

            $totalKebutuhanTeks = $hasAnyAbk ? $sumKebutuhan : '-';
            $totalSelisih = $hasAnyAbk ? ($sumTotal - $sumKebutuhan) : null;
            $totalSelisihTeks = !is_null($totalSelisih)
                ? (($totalSelisih > 0) ? '+' . $totalSelisih : (string) $totalSelisih)
                : '-';

            if (!$hasAnyAbk) {
                $totalStatus = 'ABK Belum Disetel';
            } elseif ($totalSelisih < 0) {
                $totalStatus = 'Kurang ' . abs($totalSelisih);
            } elseif ($totalSelisih > 0) {
                $totalStatus = 'Lebih +' . $totalSelisih;
            } else {
                $totalStatus = 'Sesuai ABK';
            }

            fputcsv($handle, [
                '',
                '',
                'TOTAL REKAPITULASI',
                '',
                $sumPns,
                $sumPppkPenuh,
                $sumPppkParuh,
                $sumKontrak,
                $sumTotal,
                $totalKebutuhanTeks,
                $totalSelisihTeks,
                $sumProyeksiKeluar,
                $totalStatus,
            ], $delimiter);

            // Bagian bawah: hanya sekali nama pencetak + keterangan BSrE BSSN
            fputcsv($handle, [], $delimiter);
            fputcsv($handle, ['Keterangan TTE', 'Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.'], $delimiter);
            fputcsv($handle, ['Dicetak Oleh', $tteMeta['nama_penandatangan']], $delimiter);
            fputcsv($handle, ['Waktu Cetak', $tteMeta['waktu_wita_teks']], $delimiter);

            fclose($handle);
        }, $filename, $headers);
    }

    public function cetakBezetting(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'Password akun wajib diisi untuk menerbitkan QR Code TTE dan mencetak Matriks Bezetting.',
        ]);

        $user = auth()->user();
        $hashedPassword = $user->password ?? $user->password_hash ?? '';
        if (!Hash::check($request->password, $hashedPassword)) {
            return back()->withErrors(['password' => 'Password akun tidak sesuai. Penerbitan QR Code & cetak dokumen dibatalkan.']);
        }

        $data = $this->buildDashboardData($request);
        $tteMeta = $this->buildPersonalTteMetadata($user, $data);

        return view('dashboard.cetak_bezetting', array_merge($data, [
            'tteMeta' => $tteMeta,
        ]));
    }

    private function buildPersonalTteMetadata($user, array $data): array
    {
        $waktuWita = Carbon::now('Asia/Makassar');
        $waktuWitaTeks = $waktuWita->format('d/m/Y H:i') . ' WITA';

        $pegawai = null;
        $pegawaiId = !empty($user->pegawai_id) ? (int) $user->pegawai_id : null;
        if (!$pegawaiId && Schema::hasTable('pegawai')) {
            $pegawaiId = Pegawai::where('user_id', $user->id)->value('id');
            $pegawaiId = $pegawaiId ? (int) $pegawaiId : null;
        }
        if ($pegawaiId && Schema::hasTable('pegawai')) {
            $pegawai = Pegawai::find($pegawaiId);
        }

        $namaPenandatangan = $pegawai->nama_lengkap ?? $pegawai->nama ?? $user->name ?? $user->username ?? 'Pengguna SIMPEG';

        $unitAktif = $data['unitAktif'] ?? null;
        $horizonTahun = (int) ($data['horizonTahun'] ?? 1);
        $unitNama = $unitAktif ? ($unitAktif->nama_unit ?? 'Semua Unit') : 'Semua Unit / Rekap BKD';

        // Isi QR Code ringkas: hanya identitas dokumen, nama pencetak, waktu WITA, dan keterangan BSrE BSSN
        $qrPayload = implode("\n", [
            'SIMPEG BKD KOTA MATARAM',
            'Dokumen : Matriks Bezetting SDM (' . $horizonTahun . ' Tahun)',
            'Unit : ' . $unitNama,
            'Dicetak Oleh : ' . $namaPenandatangan,
            'Waktu Cetak : ' . $waktuWitaTeks,
            'Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.',
        ]);

        return [
            'qr_payload'         => $qrPayload,
            'waktu_wita'         => $waktuWita,
            'waktu_wita_teks'    => $waktuWitaTeks,
            'nama_penandatangan' => $namaPenandatangan,
        ];
    }

    private function buildDashboardData(Request $request): array
    {
        $unitFilterId = $request->get('unit_id');
        $horizonTahun = (int) $request->get('horizon', 1);
        if ($horizonTahun < 1 || $horizonTahun > 5) {
            $horizonTahun = 1;
        }

        $units = collect();
        if (Schema::hasTable('master_unit_kerja')) {
            $unitCols = Schema::getColumnListing('master_unit_kerja');
            $selectUnit = ['id'];
            $selectUnit[] = in_array('parent_id', $unitCols, true) ? 'parent_id' : DB::raw('NULL AS parent_id');
            $selectUnit[] = in_array('kode_unit', $unitCols, true) ? 'kode_unit' : DB::raw("'' AS kode_unit");
            $selectUnit[] = in_array('nama_unit', $unitCols, true) ? 'nama_unit' : DB::raw("'-' AS nama_unit");
            $selectUnit[] = in_array('level', $unitCols, true)
                ? DB::raw('CAST(level AS TEXT) AS level_teks')
                : DB::raw("'' AS level_teks");

            $queryUnit = DB::table('master_unit_kerja')->select($selectUnit);
            if (in_array('kode_unit', $unitCols, true)) {
                $queryUnit->orderBy('kode_unit');
            }
            $units = $queryUnit->orderBy('id')->get();
        }

        $bidangList = $units->filter(function ($u) {
            $lvl = strtolower((string) $u->level_teks);
            return in_array($lvl, ['bidang', 'sekretariat', 'badan'], true);
        })->values();

        $subbidangList = $units->filter(function ($u) {
            $lvl = strtolower((string) $u->level_teks);
            return strpos($lvl, 'sub') !== false;
        })->values();

        $targetUnitIds = null;
        if (!empty($unitFilterId)) {
            $targetUnitIds = [(int) $unitFilterId];
            $childIds = $units->where('parent_id', (int) $unitFilterId)->pluck('id')->all();
            $targetUnitIds = array_unique(array_merge($targetUnitIds, $childIds));
        }

        $jabatanInfoMap = [];
        $kolomKebutuhan = null;
        if (Schema::hasTable('master_jabatan')) {
            $jabatanCols = Schema::getColumnListing('master_jabatan');
            foreach (['kebutuhan_abk', 'jumlah_kebutuhan', 'formasi_abk', 'abk', 'kebutuhan_pegawai', 'kuota_formasi'] as $cand) {
                if (in_array($cand, $jabatanCols, true)) {
                    $kolomKebutuhan = $cand;
                    break;
                }
            }

            $selectJab = ['id'];
            $selectJab[] = in_array('nama_jabatan', $jabatanCols, true) ? 'nama_jabatan' : DB::raw("'' AS nama_jabatan");
            foreach (['jenis_jabatan', 'kategori_jabatan', 'eselon', 'bup'] as $optCol) {
                if (in_array($optCol, $jabatanCols, true)) {
                    $selectJab[] = $optCol;
                }
            }
            if ($kolomKebutuhan) {
                $selectJab[] = "{$kolomKebutuhan} as keb_abk";
            }

            foreach (DB::table('master_jabatan')->select($selectJab)->get() as $jr) {
                $jabatanInfoMap[$jr->id] = $jr;
            }
        }

        $pegawaiAktif = collect();
        $kolomKontrak = null;
        if (Schema::hasTable('pegawai')) {
            $pegawaiCols = Schema::getColumnListing('pegawai');
            $kolomUnit = collect(['unit_kerja_aktif_id', 'unit_kerja_id'])->first(function ($c) use ($pegawaiCols) {
                return in_array($c, $pegawaiCols, true);
            });
            $kolomJabatan = collect(['jabatan_aktif_id', 'jabatan_id'])->first(function ($c) use ($pegawaiCols) {
                return in_array($c, $pegawaiCols, true);
            });
            $kolomStatus = collect(['status_kepegawaian', 'status_pegawai'])->first(function ($c) use ($pegawaiCols) {
                return in_array($c, $pegawaiCols, true);
            });
            $kolomTglLahir = collect(['tgl_lahir', 'tanggal_lahir'])->first(function ($c) use ($pegawaiCols) {
                return in_array($c, $pegawaiCols, true);
            });
            $kolomPensiun = collect(['tanggal_pensiun', 'tmt_pensiun', 'tanggal_bup'])->first(function ($c) use ($pegawaiCols) {
                return in_array($c, $pegawaiCols, true);
            });
            $kolomKontrak = collect(['tanggal_selesai_kontrak', 'tanggal_berakhir_kontrak', 'tmt_akhir_kontrak', 'akhir_kontrak'])
                ->first(function ($c) use ($pegawaiCols) {
                    return in_array($c, $pegawaiCols, true);
                });

            $selectPegawai = ['id'];
            $selectPegawai[] = $kolomUnit ? "{$kolomUnit} as unit_kerja_aktif_id" : DB::raw('NULL AS unit_kerja_aktif_id');
            $selectPegawai[] = $kolomJabatan ? "{$kolomJabatan} as jabatan_aktif_id" : DB::raw('NULL AS jabatan_aktif_id');
            $selectPegawai[] = $kolomStatus
                ? DB::raw("CAST({$kolomStatus} AS TEXT) AS status_teks")
                : DB::raw("'PNS' AS status_teks");
            $selectPegawai[] = $kolomTglLahir ? "{$kolomTglLahir} as tgl_lahir_db" : DB::raw('NULL AS tgl_lahir_db');
            $selectPegawai[] = $kolomPensiun ? "{$kolomPensiun} as tgl_pensiun_db" : DB::raw('NULL AS tgl_pensiun_db');
            $selectPegawai[] = $kolomKontrak ? "{$kolomKontrak} as tgl_kontrak_db" : DB::raw('NULL AS tgl_kontrak_db');

            $pegawaiQuery = DB::table('pegawai')->select($selectPegawai);
            if (in_array('is_aktif', $pegawaiCols, true)) {
                $pegawaiQuery->where('is_aktif', true);
            }
            if (in_array('deleted_at', $pegawaiCols, true)) {
                $pegawaiQuery->whereNull('deleted_at');
            }
            if (is_array($targetUnitIds) && $kolomUnit) {
                $pegawaiQuery->whereIn($kolomUnit, $targetUnitIds);
            }

            $pegawaiAktif = $pegawaiQuery->get();
        }

        $kontrakMapByPegawai = [];
        if (!$kolomKontrak && Schema::hasTable('riwayat_kontrak_kerja')) {
            $rkCols = Schema::getColumnListing('riwayat_kontrak_kerja');
            $tglSelesaiCol = collect(['tanggal_selesai', 'tanggal_berakhir', 'tgl_selesai', 'akhir_kontrak'])
                ->first(function ($c) use ($rkCols) {
                    return in_array($c, $rkCols, true);
                });
            if ($tglSelesaiCol && in_array('pegawai_id', $rkCols, true)) {
                $rowsRk = DB::table('riwayat_kontrak_kerja')
                    ->select('pegawai_id', "{$tglSelesaiCol} as tgl_selesai")
                    ->whereNotNull($tglSelesaiCol)
                    ->orderByDesc($tglSelesaiCol)
                    ->get();
                foreach ($rowsRk as $rk) {
                    if (!isset($kontrakMapByPegawai[$rk->pegawai_id])) {
                        $kontrakMapByPegawai[$rk->pegawai_id] = $rk->tgl_selesai;
                    }
                }
            }
        }

        $klasifikasiStatus = function (string $status): string {
            $s = strtoupper(trim($status));
            if (in_array($s, ['PNS', 'CPNS'], true)) {
                return 'pns';
            }
            if (strpos($s, 'PARUH') !== false) {
                return 'pppk_paruh';
            }
            if (strpos($s, 'PPPK') !== false) {
                return 'pppk_penuh';
            }
            return 'kontrak';
        };

        $hitungUsiaBup = function ($peg) use ($jabatanInfoMap): int {
            $jab = !empty($peg->jabatan_aktif_id) ? ($jabatanInfoMap[$peg->jabatan_aktif_id] ?? null) : null;
            if ($jab && !empty($jab->bup) && is_numeric($jab->bup)) {
                return (int) $jab->bup;
            }

            $teksGabungan = strtolower(implode(' ', array_filter([
                optional($jab)->nama_jabatan ?? '',
                optional($jab)->jenis_jabatan ?? '',
                optional($jab)->kategori_jabatan ?? '',
                optional($jab)->eselon ?? '',
            ])));

            $isEselonIIAtauFungsional =
                strpos($teksGabungan, 'fungsional') !== false ||
                preg_match('/\beselon\s*(ii|2)\b/i', $teksGabungan) ||
                strpos($teksGabungan, 'jpt pratama') !== false ||
                strpos($teksGabungan, 'pimpinan tinggi pratama') !== false ||
                strpos($teksGabungan, 'kepala badan') !== false ||
                strpos($teksGabungan, 'sekretaris daerah') !== false;

            return $isEselonIIAtauFungsional ? 60 : 58;
        };

        $stats = [
            'total'      => $pegawaiAktif->count(),
            'pns'        => $pegawaiAktif->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'pns';
            })->count(),
            'pppk_penuh' => $pegawaiAktif->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'pppk_penuh';
            })->count(),
            'pppk_paruh' => $pegawaiAktif->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'pppk_paruh';
            })->count(),
            'kontrak'    => $pegawaiAktif->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'kontrak';
            })->count(),
        ];

        $batasProyeksi = Carbon::now('Asia/Makassar')->addYears($horizonTahun)->endOfDay();

        $evaluasiProyeksi = function ($peg) use (
            $klasifikasiStatus,
            $hitungUsiaBup,
            $kontrakMapByPegawai,
            $batasProyeksi
        ): array {
            $kat = $klasifikasiStatus((string) $peg->status_teks);
            $akanPensiun = false;
            $kontrakAkanSelesai = false;

            if ($kat === 'pns') {
                if (!empty($peg->tgl_pensiun_db)) {
                    $akanPensiun = Carbon::parse($peg->tgl_pensiun_db)->lte($batasProyeksi);
                } elseif (!empty($peg->tgl_lahir_db)) {
                    $usiaBup = $hitungUsiaBup($peg);
                    $tglBup = Carbon::parse($peg->tgl_lahir_db)->addYears($usiaBup);
                    $akanPensiun = $tglBup->lte($batasProyeksi);
                }
            } elseif (in_array($kat, ['pppk_penuh', 'pppk_paruh', 'kontrak'], true)) {
                $tglKontrakRaw = $peg->tgl_kontrak_db ?? ($kontrakMapByPegawai[$peg->id] ?? null);
                if (!empty($tglKontrakRaw)) {
                    $kontrakAkanSelesai = Carbon::parse($tglKontrakRaw)->lte($batasProyeksi);
                }
            }

            return [
                'bup'     => $akanPensiun,
                'kontrak' => $kontrakAkanSelesai,
                'keluar'  => $akanPensiun || $kontrakAkanSelesai,
            ];
        };

        $kebutuhanPerUnit = [];
        if ($kolomKebutuhan) {
            foreach ($pegawaiAktif as $peg) {
                if (!empty($peg->unit_kerja_aktif_id) && !empty($peg->jabatan_aktif_id)) {
                    $uid = (int) $peg->unit_kerja_aktif_id;
                    $jid = (int) $peg->jabatan_aktif_id;
                    $kebVal = optional($jabatanInfoMap[$jid] ?? null)->keb_abk;
                    if (!is_null($kebVal)) {
                        $kebutuhanPerUnit[$uid][$jid] = (int) $kebVal;
                    }
                }
            }
        }

        $bezettingUnit = [];
        $totalProyeksiKeluarAll = 0;

        foreach ($units as $unit) {
            if (!empty($unitFilterId) && (int) $unit->id !== (int) $unitFilterId && (int) ($unit->parent_id ?? 0) !== (int) $unitFilterId) {
                continue;
            }

            $pegawaiUnit = $pegawaiAktif->where('unit_kerja_aktif_id', $unit->id);

            $pnsCount = $pegawaiUnit->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'pns';
            })->count();
            $pppkPenuhCount = $pegawaiUnit->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'pppk_penuh';
            })->count();
            $pppkParuhCount = $pegawaiUnit->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'pppk_paruh';
            })->count();
            $kontrakCount = $pegawaiUnit->filter(function ($p) use ($klasifikasiStatus) {
                return $klasifikasiStatus((string) $p->status_teks) === 'kontrak';
            })->count();
            $totalRiil = $pegawaiUnit->count();

            $bupCount = 0;
            $kontrakSelesaiCount = 0;
            foreach ($pegawaiUnit as $pu) {
                $pr = $evaluasiProyeksi($pu);
                if ($pr['bup']) {
                    $bupCount++;
                }
                if ($pr['kontrak']) {
                    $kontrakSelesaiCount++;
                }
            }
            $proyeksiKeluar = $bupCount + $kontrakSelesaiCount;
            $totalProyeksiKeluarAll += $proyeksiKeluar;

            $hasAbkData = $kolomKebutuhan && isset($kebutuhanPerUnit[$unit->id]);
            $kebutuhanUnit = $hasAbkData ? array_sum($kebutuhanPerUnit[$unit->id]) : ($kolomKebutuhan ? 0 : null);
            $selisih = !is_null($kebutuhanUnit) ? ($totalRiil - $kebutuhanUnit) : null;

            if (is_null($kebutuhanUnit)) {
                $statusLabel = 'ABK Belum Disetel';
                $statusTone  = 'neutral';
            } elseif ($selisih < 0) {
                $statusLabel = 'Kurang ' . abs($selisih);
                $statusTone  = 'danger';
            } elseif ($selisih > 0) {
                $statusLabel = 'Lebih +' . $selisih;
                $statusTone  = 'warning';
            } else {
                $statusLabel = 'Sesuai ABK';
                $statusTone  = 'success';
            }

            $lvl = strtolower((string) $unit->level_teks);
            $bezettingUnit[] = [
                'id'                    => $unit->id,
                'kode_unit'             => $unit->kode_unit,
                'nama'                  => $unit->nama_unit,
                'level'                 => $unit->level_teks,
                'is_sub'                => strpos($lvl, 'sub') !== false,
                'pns'                   => $pnsCount,
                'pppk_penuh'            => $pppkPenuhCount,
                'pppk_paruh'            => $pppkParuhCount,
                'kontrak'               => $kontrakCount,
                'total'                 => $totalRiil,
                'has_abk'               => !is_null($kebutuhanUnit),
                'kebutuhan'             => $kebutuhanUnit,
                'selisih'               => $selisih,
                'bup_count'             => $bupCount,
                'kontrak_selesai_count' => $kontrakSelesaiCount,
                'proyeksi_keluar'       => $proyeksiKeluar,
                'status_label'          => $statusLabel,
                'status_tone'           => $statusTone,
            ];
        }

        $unitAktif = !empty($unitFilterId) ? $units->firstWhere('id', (int) $unitFilterId) : null;

        return compact(
            'stats',
            'bezettingUnit',
            'bidangList',
            'subbidangList',
            'unitFilterId',
            'unitAktif',
            'horizonTahun',
            'totalProyeksiKeluarAll',
            'kolomKebutuhan'
        );
    }
}