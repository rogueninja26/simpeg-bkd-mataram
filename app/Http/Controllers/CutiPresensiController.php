<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDokumen;
use App\Models\HariLibur;
use App\Models\Pegawai;
use App\Models\PengajuanCutiIzin;
use App\Models\RekapPresensiBulanan;
use App\Services\ApprovalRoutingService;
use App\Services\CutiPresensiService;
use App\Services\HariKerjaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CutiPresensiController extends Controller
{
    protected CutiPresensiService $service;
    protected HariKerjaService $hariKerjaService;

    public function __construct(CutiPresensiService $service, HariKerjaService $hariKerjaService)
    {
        $this->service = $service;
        $this->hariKerjaService = $hariKerjaService;
    }

    /**
     * Hitung saldo & hak cuti ASN sesuai PP 11/2017 jo. PP 17/2020 & Perka BKN 7/2021.
     */
    private function hitungSaldoCutiPegawai(?Pegawai $pegawai, int $tahun): array
    {
        $default = [
            'tahun'                => $tahun,
            'masa_kerja_tahun'     => 0,
            'is_non_asn'           => false,
            'layak_cuti_tahunan'   => false,
            'layak_cuti_besar'     => false,
            'gugur_karena_besar'   => false,
            'kuota_dasar'          => 12,
            'sisa_tahun_lalu'      => 0,
            'total_hak_tahunan'    => 12,
            'terpakai_disetujui'   => 0,
            'sedang_diajukan'      => 0,
            'sisa_tersedia'        => 12,
            'catatan_regulasi'     => 'Data pegawai belum tertaut.',
        ];

        if (!$pegawai) {
            return $default;
        }

        $isNonAsn = in_array(strtoupper((string) $pegawai->status_kepegawaian), ['KONTRAK', 'PPPK_PARUH', 'NON_ASN'], true);

        // Hitung masa kerja dari TMT CPNS / TMT Awal Masuk / TMT Pangkat pertama
        $tmtAwal = $pegawai->tmt_cpns ?? $pegawai->tmt_awal_masuk ?? null;
        if (!$tmtAwal) {
            $pangkatPertama = $pegawai->riwayatPangkat()->orderBy('tmt_pangkat')->first();
            $tmtAwal = $pangkatPertama->tmt_pangkat ?? null;
        }

        $masaKerjaTahun = $tmtAwal ? Carbon::parse($tmtAwal)->diffInYears(now()) : 5;
        $layakCutiTahunan = !$isNonAsn && ($masaKerjaTahun >= 1);
        $layakCutiBesar   = !$isNonAsn && (strtoupper((string) $pegawai->status_kepegawaian) === 'PNS') && ($masaKerjaTahun >= 5);

        // Cek apakah mengambil Cuti Besar pada tahun berjalan (menggugurkan Cuti Tahunan tahun berjalan)
        $adaCutiBesar = PengajuanCutiIzin::where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_izin', 'Cuti_Besar')
            ->whereYear('tgl_mulai', $tahun)
            ->whereIn('status_approval', ['Diajukan', 'Disetujui_Atasan', 'Disetujui_Kaban'])
            ->exists();

        // Hitung carry-over sisa cuti tahun lalu (maksimal 6 hari kerja per Perka BKN 7/2021)
        $terpakaiTahunLalu = (int) PengajuanCutiIzin::where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_izin', 'Cuti_Tahunan')
            ->whereYear('tgl_mulai', $tahun - 1)
            ->whereIn('status_approval', ['Disetujui_Atasan', 'Disetujui_Kaban'])
            ->sum('jumlah_hari_kerja');

        $adaRiwayatTahunLalu = PengajuanCutiIzin::where('pegawai_id', $pegawai->id)
            ->whereYear('tgl_mulai', $tahun - 1)
            ->exists();

        $sisaTahunLalu = ($layakCutiTahunan && !$adaCutiBesar && $adaRiwayatTahunLalu)
            ? min(6, max(0, 12 - $terpakaiTahunLalu))
            : 0;

        $kuotaDasar = ($layakCutiTahunan && !$adaCutiBesar) ? 12 : 0;
        $totalHak   = $kuotaDasar + $sisaTahunLalu;

        $terpakaiDisetujui = (int) PengajuanCutiIzin::where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_izin', 'Cuti_Tahunan')
            ->whereYear('tgl_mulai', $tahun)
            ->whereIn('status_approval', ['Disetujui_Atasan', 'Disetujui_Kaban'])
            ->sum('jumlah_hari_kerja');

        $sedangDiajukan = (int) PengajuanCutiIzin::where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_izin', 'Cuti_Tahunan')
            ->whereYear('tgl_mulai', $tahun)
            ->where('status_approval', 'Diajukan')
            ->sum('jumlah_hari_kerja');

        $sisaTersedia = max(0, $totalHak - $terpakaiDisetujui - $sedangDiajukan);

        $catatan = 'Kuota dasar ASN 12 hari kerja/tahun (PP 11/2017 & Perka BKN 7/2021).';
        if ($isNonAsn) {
            $catatan = 'Status Kontrak / PPPK Paruh Waktu hanya menggunakan jenis Izin Kontrak.';
        } elseif (!$layakCutiTahunan) {
            $catatan = 'Masa kerja kurang dari 1 tahun terus-menerus: belum memenuhi syarat Cuti Tahunan.';
        } elseif ($adaCutiBesar) {
            $catatan = 'Hak Cuti Tahunan tahun berjalan gugur karena pegawai mengambil Cuti Besar.';
        }

        return [
            'tahun'              => $tahun,
            'masa_kerja_tahun'   => $masaKerjaTahun,
            'is_non_asn'         => $isNonAsn,
            'layak_cuti_tahunan' => $layakCutiTahunan,
            'layak_cuti_besar'   => $layakCutiBesar,
            'gugur_karena_besar' => $adaCutiBesar,
            'kuota_dasar'        => $kuotaDasar,
            'sisa_tahun_lalu'    => $sisaTahunLalu,
            'total_hak_tahunan'  => $totalHak,
            'terpakai_disetujui' => $terpakaiDisetujui,
            'sedang_diajukan'    => $sedangDiajukan,
            'sisa_tersedia'      => $sisaTersedia,
            'catatan_regulasi'   => $catatan,
        ];
    }

    /**
     * Hitung durasi hari sesuai kategori cuti BKN:
     * - Cuti Tahunan & Izin Kontrak => Hari Kerja Aktif (menghindari akhir pekan & master hari_libur)
     * - Cuti Sakit, Melahirkan, Alasan Penting, Cuti Besar => Hari Kalender
     */
    private function hitungDurasiSesuaiRegulasi(string $jenisCuti, string $tglMulai, string $tglSelesai, ?Pegawai $pegawai = null): int
    {
        $start = Carbon::parse($tglMulai)->startOfDay();
        $end   = Carbon::parse($tglSelesai)->startOfDay();

        if ($end->lt($start)) {
            return 0;
        }

        if (in_array($jenisCuti, ['Cuti_Tahunan', 'Izin_Kontrak'], true)) {
            $namaPola = strtolower((string) optional(optional($pegawai)->polaKerja)->nama_pola);
            $isEnamHariKerja = str_contains($namaPola, '6 hari') || str_contains($namaPola, 'enam hari');

            $hariKerja = 0;
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                if ($this->hariKerjaService->isHariKerja($cursor, $isEnamHariKerja)) {
                    $hariKerja++;
                }
                $cursor->addDay();
            }
            return $hariKerja;
        }

        // Cuti Sakit, Cuti Melahirkan, Cuti Alasan Penting, dan Cuti Besar dihitung hari kalender
        return $start->diffInDays($end) + 1;
    }

    /**
     * Halaman Utama Modul Cuti, Izin & Rekap Presensi Bulanan
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $pegawaiLogin = Pegawai::with(['riwayatPangkat', 'polaKerja'])->where('user_id', $user->id)->first();
        $roleName = $user->role->nama_role ?? 'Pegawai';

        $bulan = (int) $request->get('bulan', date('n'));
        $tahun = (int) $request->get('tahun', date('Y'));

        $saldoCuti = $this->hitungSaldoCutiPegawai($pegawaiLogin, $tahun);

        // Daftar tanggal merah aktif (tahun lalu s.d. tahun depan) untuk kalkulasi otomatis tanggal selesai di UI
        $hariLiburAktif = HariLibur::getDaftarTanggalAktif($tahun - 1, $tahun + 1);

        // Deteksi apakah pegawai memiliki pola 6 hari kerja (Sabtu masuk) atau standar 5 hari kerja (Senin-Jumat)
        $namaPola = strtolower((string) optional(optional($pegawaiLogin)->polaKerja)->nama_pola);
        $isEnamHariKerja = str_contains($namaPola, '6 hari') || str_contains($namaPola, 'enam hari');

        $isAdminOrPimpinan = in_array($roleName, [
            'SuperAdmin', 'Superadmin', 'Operator_Kepegawaian', 'Admin_Kepegawaian', 'Operator', 'Pimpinan', 'Kaban'
        ], true);

        // Query Pengajuan Cuti/Izin beserta tiket approval terpusat
        $queryCuti = PengajuanCutiIzin::with([
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'atasan',
            'approvalDokumen.finalSigner',
        ])->orderByDesc('id');

        if (!$isAdminOrPimpinan) {
            $queryCuti->where('pegawai_id', $pegawaiLogin->id ?? 0);
        }

        $daftarCuti = $queryCuti->paginate(10, ['*'], 'cuti_page');

        // Query Rekap Presensi Bulanan
        $queryPresensi = RekapPresensiBulanan::with(['pegawai.unitKerja'])
            ->where('bulan', $bulan)
            ->where('tahun', $tahun);

        if (!$isAdminOrPimpinan) {
            $queryPresensi->where('pegawai_id', $pegawaiLogin->id ?? 0);
        }

        $rekapPresensi = $queryPresensi->get();

        return view('cuti_presensi.index', compact(
            'pegawaiLogin',
            'roleName',
            'saldoCuti',
            'hariLiburAktif',
            'isEnamHariKerja',
            'daftarCuti',
            'rekapPresensi',
            'bulan',
            'tahun'
        ));
    }

    /**
     * Halaman Cetak Surat Cuti / Izin (Format Legal Portrait + QR Code TTE)
     */
    public function cetak(int $id)
    {
        $user = Auth::user();
        $pegawaiLogin = Pegawai::where('user_id', $user->id)->first();
        $roleName = $user->role->nama_role ?? 'Pegawai';

        $cuti = PengajuanCutiIzin::with([
            'pegawai.unitKerjaAktif',
            'pegawai.jabatanAktif',
            'pegawai.riwayatPangkat' => fn($q) => $q->where('is_aktif', true)->with('golongan'),
            'atasan.jabatanAktif',
            'approvalDokumen.finalSigner',
            'approvalDokumen.steps.approver.jabatanAktif',
        ])->findOrFail($id);

        if (!in_array($roleName, ['SuperAdmin', 'Superadmin', 'Operator_Kepegawaian', 'Admin_Kepegawaian', 'Operator', 'Pimpinan', 'Kaban'], true)) {
            abort_unless(($pegawaiLogin->id ?? 0) === $cuti->pegawai_id, 403);
        }

        return view('cuti_presensi.cetak', compact('cuti'));
    }

    /**
     * Simpan Pengajuan Cuti / Izin Mandiri dengan Validasi Regulasi ASN BKN & TTE Pemohon
     */
    public function store(Request $request, ApprovalRoutingService $routingService)
    {
        $user = Auth::user();
        $pegawai = Pegawai::with(['riwayatPangkat', 'polaKerja'])->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'jenis_cuti_izin'    => ['required', Rule::in([
                'Cuti_Tahunan',
                'Cuti_Sakit',
                'Cuti_Melahirkan',
                'Cuti_Alasan_Penting',
                'Cuti_Besar',
                'Izin_Kontrak',
            ])],
            'tgl_mulai'          => 'required|date',
            'tgl_selesai'        => 'required|date|after_or_equal:tgl_mulai',
            'alasan'             => 'required|string|max:1000',
            'alamat_selama_cuti' => 'required|string|max:500',
            'lampiran_bukti'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'passphrase_tte'     => 'required|string|min:6',
        ], [
            'alamat_selama_cuti.required' => 'Alamat selama menjalankan cuti wajib diisi.',
            'passphrase_tte.required'     => 'Passphrase / Kata Sandi TTE Pemohon wajib diisi sebagai pengganti tanda tangan.',
            'passphrase_tte.min'          => 'Passphrase / Kata Sandi TTE minimal 6 karakter.',
        ]);

        // Verifikasi Passphrase / Kata Sandi TTE Pemohon terhadap akun login SIMPEG
        $pinValid = false;
        if (!empty($user->pin_tte) && Hash::check($validated['passphrase_tte'], $user->pin_tte)) {
            $pinValid = true;
        } elseif (!empty($user->password) && Hash::check($validated['passphrase_tte'], $user->password)) {
            $pinValid = true;
        }

        if (!$pinValid) {
            return back()->withErrors([
                'passphrase_tte' => 'Passphrase / Kata Sandi TTE pemohon tidak sesuai. Gunakan kata sandi akun SIMPEG Anda.'
            ])->withInput();
        }

        $jenis = $validated['jenis_cuti_izin'];
        $statusPegawai = strtoupper((string) $pegawai->status_kepegawaian);

        // 1. Validasi Status Kepegawaian (Kontrak / PPPK Paruh Waktu)
        if (in_array($statusPegawai, ['KONTRAK', 'PPPK_PARUH', 'NON_ASN'], true) && $jenis !== 'Izin_Kontrak') {
            return back()->withErrors([
                'jenis_cuti_izin' => 'Pegawai Kontrak / PPPK Paruh Waktu hanya dapat memilih jenis Izin Kontrak.'
            ])->withInput();
        }

        if (!in_array($statusPegawai, ['KONTRAK', 'PPPK_PARUH', 'NON_ASN'], true) && $jenis === 'Izin_Kontrak') {
            return back()->withErrors([
                'jenis_cuti_izin' => 'ASN (PNS / PPPK Penuh Waktu) wajib menggunakan jenis Cuti ASN, bukan Izin Kontrak.'
            ])->withInput();
        }

        // 2. Validasi Anti-Overlap (Bentrok tanggal dengan cuti aktif lain)
        $bentrokCuti = PengajuanCutiIzin::where('pegawai_id', $pegawai->id)
            ->whereIn('status_approval', ['Diajukan', 'Disetujui_Atasan', 'Disetujui_Kaban'])
            ->where(function ($q) use ($validated) {
                $q->whereBetween('tgl_mulai', [$validated['tgl_mulai'], $validated['tgl_selesai']])
                  ->orWhereBetween('tgl_selesai', [$validated['tgl_mulai'], $validated['tgl_selesai']])
                  ->orWhere(function ($sub) use ($validated) {
                      $sub->where('tgl_mulai', '<=', $validated['tgl_mulai'])
                          ->where('tgl_selesai', '>=', $validated['tgl_selesai']);
                  });
            })
            ->first();

        if ($bentrokCuti) {
            return back()->withErrors([
                'tgl_mulai' => "Rentang tanggal bertabrakan dengan pengajuan {$bentrokCuti->label_jenis} ({$bentrokCuti->tgl_mulai->format('d/m/Y')} - {$bentrokCuti->tgl_selesai->format('d/m/Y')}) yang masih aktif."
            ])->withInput();
        }

        // 3. Hitung Durasi (Hari Kerja vs Hari Kalender sesuai jenis cuti & master hari libur)
        $jumlahHari = $this->hitungDurasiSesuaiRegulasi($jenis, $validated['tgl_mulai'], $validated['tgl_selesai'], $pegawai);
        if ($jumlahHari <= 0) {
            return back()->withErrors([
                'tgl_mulai' => 'Rentang tanggal yang dipilih tidak memiliki hari kerja aktif.'
            ])->withInput();
        }

        // 4. Validasi Spesifik per Jenis Cuti Pemerintah (PP 11/2017 & Perka BKN 7/2021)
        $tahunCuti = (int) Carbon::parse($validated['tgl_mulai'])->year;
        $saldo = $this->hitungSaldoCutiPegawai($pegawai, $tahunCuti);

        if ($jenis === 'Cuti_Tahunan') {
            if (!$saldo['layak_cuti_tahunan']) {
                return back()->withErrors([
                    'jenis_cuti_izin' => 'Cuti Tahunan mensyaratkan masa kerja minimal 1 tahun secara terus-menerus (Perka BKN No. 7 Tahun 2021).'
                ])->withInput();
            }
            if ($saldo['gugur_karena_besar']) {
                return back()->withErrors([
                    'jenis_cuti_izin' => "Hak Cuti Tahunan tahun {$tahunCuti} telah gugur karena Anda mengambil Cuti Besar pada tahun yang sama."
                ])->withInput();
            }
            if ($jumlahHari > $saldo['sisa_tersedia']) {
                return back()->withErrors([
                    'tgl_selesai' => "Pengajuan ({$jumlahHari} hari kerja) melebihi sisa kuota Cuti Tahunan Anda tahun {$tahunCuti} ({$saldo['sisa_tersedia']} hari kerja tersisa dari total hak {$saldo['total_hak_tahunan']} hari)."
                ])->withInput();
            }
        }

        if ($jenis === 'Cuti_Besar') {
            if (!$saldo['layak_cuti_besar']) {
                return back()->withErrors([
                    'jenis_cuti_izin' => 'Cuti Besar hanya untuk PNS dengan masa kerja minimal 5 tahun secara terus-menerus.'
                ])->withInput();
            }
            if ($jumlahHari > 90) {
                return back()->withErrors([
                    'tgl_selesai' => 'Durasi Cuti Besar maksimal 3 bulan (90 hari kalender).'
                ])->withInput();
            }
        }

        if ($jenis === 'Cuti_Melahirkan') {
            if (strtoupper((string) $pegawai->jenis_kelamin) !== 'P') {
                return back()->withErrors([
                    'jenis_cuti_izin' => 'Cuti Melahirkan hanya diperuntukkan bagi ASN Perempuan. ASN Pria yang mendampingi istri melahirkan dapat mengajukan Cuti Karena Alasan Penting.'
                ])->withInput();
            }
            if ($jumlahHari > 90) {
                return back()->withErrors([
                    'tgl_selesai' => 'Durasi Cuti Melahirkan maksimal 3 bulan (90 hari kalender).'
                ])->withInput();
            }
        }

        if ($jenis === 'Cuti_Alasan_Penting') {
            if ($jumlahHari > 30) {
                return back()->withErrors([
                    'tgl_selesai' => 'Durasi Cuti Karena Alasan Penting maksimal 1 bulan (30 hari kalender).'
                ])->withInput();
            }
            if (!$request->hasFile('lampiran_bukti')) {
                return back()->withErrors([
                    'lampiran_bukti' => 'Cuti Karena Alasan Penting wajib melampirkan dokumen bukti pendukung (Surat Keterangan Sakit/Kematian/Nikah/Kelahiran).'
                ])->withInput();
            }
        }

        if ($jenis === 'Cuti_Sakit' && $jumlahHari > 1 && !$request->hasFile('lampiran_bukti')) {
            return back()->withErrors([
                'lampiran_bukti' => 'Cuti Sakit lebih dari 1 hari wajib melampirkan Surat Keterangan Dokter (PP 11/2017 Pasal 321).'
            ])->withInput();
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran_bukti')) {
            $lampiranPath = $request->file('lampiran_bukti')->store('dokumen_cuti/lampiran', 'public');
        }

        $tiketCreated = null;
        $satuanHari = in_array($jenis, ['Cuti_Tahunan', 'Izin_Kontrak'], true) ? 'Hari Kerja' : 'Hari Kalender';

        DB::transaction(function () use ($pegawai, $validated, $jumlahHari, $satuanHari, $lampiranPath, $user, $request, $routingService, &$tiketCreated) {
            // atasan_id otomatis ditentukan oleh Hierarki Approval pada modul Administrasi Sistem
            $cuti = PengajuanCutiIzin::create([
                'pegawai_id'          => $pegawai->id,
                'atasan_id'           => null,
                'jenis_cuti_izin'     => $validated['jenis_cuti_izin'],
                'tgl_mulai'           => $validated['tgl_mulai'],
                'tgl_selesai'         => $validated['tgl_selesai'],
                'jumlah_hari_kerja'   => $jumlahHari,
                'alasan'              => $validated['alasan'],
                'alamat_selama_cuti'  => $validated['alamat_selama_cuti'],
                'lampiran_bukti_path' => $lampiranPath,
                'status_approval'     => 'Diajukan',
            ]);

            $jenisLabel = str_replace('_', ' ', $validated['jenis_cuti_izin']);
            $nipPegawai = $pegawai->nomor_induk ?? $pegawai->nip ?? '-';

            $tiketCreated = $routingService->initiateApproval([
                'modul'              => 'CUTI',
                'referensi_tabel'    => 'pengajuan_cuti_izin',
                'referensi_id'       => $cuti->id,
                'judul_dokumen'      => "{$jenisLabel} ({$jumlahHari} {$satuanHari}) - {$pegawai->nama_lengkap} (NIP. {$nipPegawai})",
                'pemohon_pegawai_id' => $pegawai->id,
                'tanggal_dokumen'    => $validated['tgl_mulai'],
            ]);

            // Sinkronkan atasan_id pertama dari Hierarki Approval (relasi steps sudah diurutkan berdasarkan step_order)
            $firstStep = $tiketCreated->steps()->first();
            $atasanStepId = $firstStep->approver_id ?? $firstStep->approver_pegawai_id ?? null;
            if (!empty($atasanStepId)) {
                $cuti->update(['atasan_id' => $atasanStepId]);
            }

            $auditPayload = $cuti->toArray();
            $auditPayload['tte_pemohon_verified_at'] = now()->timezone('Asia/Makassar')->toDateTimeString();
            $auditPayload['tte_pemohon_hash'] = substr(hash('sha256', $pegawai->id . '|' . $cuti->id . '|' . $tiketCreated->nomor_tiket), 0, 16);

            $this->service->catatAuditLog(
                $user->id,
                'INSERT_PENGAJUAN_CUTI_TTE',
                'pengajuan_cuti_izin',
                $cuti->id,
                null,
                $auditPayload,
                $request->ip()
            );
        });

        return redirect()->route('cuti-presensi.index')
            ->with('success', "Pengajuan cuti/izin berhasil ditandatangani elektronik & diteruskan ke Pusat Approval (Tiket: {$tiketCreated->nomor_tiket}).");
    }

    /**
     * Hapus Pengajuan Cuti / Izin (Semua Role dengan pembatasan kepemilikan & status bagi Pegawai)
     */
    public function destroy(Request $request, int $id)
    {
        $user = Auth::user();
        $roleName = $user->role->nama_role ?? 'Pegawai';
        $pegawaiLogin = Pegawai::where('user_id', $user->id)->first();

        $cuti = PengajuanCutiIzin::findOrFail($id);

        $isAdminOrOp = in_array($roleName, [
            'SuperAdmin', 'Superadmin', 'Operator_Kepegawaian', 'Admin_Kepegawaian', 'Operator'
        ], true);

        if (!$isAdminOrOp) {
            if (($pegawaiLogin->id ?? 0) !== $cuti->pegawai_id) {
                abort(403, 'Anda hanya dapat menghapus pengajuan cuti/izin milik Anda sendiri.');
            }
            if ($cuti->status_approval === 'Disetujui_Kaban') {
                return back()->with('error', 'Pengajuan cuti yang sudah disetujui TTE Kepala Badan tidak dapat dihapus secara mandiri. Hubungi Operator Kepegawaian.');
            }
        }

        DB::transaction(function () use ($cuti, $user, $request) {
            $oldData = $cuti->toArray();

            if (!empty($cuti->lampiran_bukti_path) && Storage::disk('public')->exists($cuti->lampiran_bukti_path)) {
                Storage::disk('public')->delete($cuti->lampiran_bukti_path);
            }

            ApprovalDokumen::where('modul', 'CUTI')
                ->where('referensi_id', $cuti->id)
                ->delete();

            $cuti->delete();

            $this->service->catatAuditLog(
                $user->id,
                'DELETE_PENGAJUAN_CUTI',
                'pengajuan_cuti_izin',
                $oldData['id'],
                $oldData,
                null,
                $request->ip()
            );
        });

        return redirect()->route('cuti-presensi.index')
            ->with('success', 'Data pengajuan cuti/izin dan tiket approval terkait berhasil dihapus.');
    }

    /**
     * Redirect approval lama ke Pusat Approval Terpadu
     */
    public function prosesApproval(Request $request, int $id)
    {
        return redirect()->route('approval.index', ['modul' => 'CUTI'])
            ->with('success', 'Proses paraf dan tanda tangan pengajuan cuti kini terpusat di menu Pusat Approval.');
    }

    /**
     * Input / Generate Rekap Presensi Bulanan oleh Operator Kepegawaian
     */
    public function storeRekapPresensi(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id'            => 'required|exists:pegawai,id',
            'bulan'                 => 'required|integer|min:1|max:12',
            'tahun'                 => 'required|integer|min:2024|max:2035',
            'wajib_hari_kerja'      => 'required|integer|min:1|max:31',
            'jumlah_hadir'          => 'required|integer|min:0|max:31',
            'jumlah_dinas_luar'     => 'nullable|integer|min:0|max:31',
            'total_terlambat_menit' => 'nullable|integer|min:0',
            'tanpa_keterangan'      => 'nullable|integer|min:0|max:31',
        ]);

        $cutiApproved = PengajuanCutiIzin::where('pegawai_id', $validated['pegawai_id'])
            ->where('status_approval', 'Disetujui_Kaban')
            ->whereYear('tgl_mulai', $validated['tahun'])
            ->whereMonth('tgl_mulai', $validated['bulan'])
            ->sum('jumlah_hari_kerja');

        $dinasLuar = $validated['jumlah_dinas_luar'] ?? 0;
        $terlambat = $validated['total_terlambat_menit'] ?? 0;
        $alpa      = $validated['tanpa_keterangan'] ?? 0;

        $totalTerpenuhi = $validated['jumlah_hadir'] + $cutiApproved + $dinasLuar;
        $persenDisiplin = $validated['wajib_hari_kerja'] > 0
            ? min(100, round(($totalTerpenuhi / $validated['wajib_hari_kerja']) * 100, 2))
            : 100.00;

        RekapPresensiBulanan::updateOrCreate(
            [
                'pegawai_id' => $validated['pegawai_id'],
                'bulan'      => $validated['bulan'],
                'tahun'      => $validated['tahun'],
            ],
            [
                'wajib_hari_kerja'      => $validated['wajib_hari_kerja'],
                'jumlah_hadir'          => $validated['jumlah_hadir'],
                'jumlah_cuti_izin'      => $cutiApproved,
                'jumlah_dinas_luar'     => $dinasLuar,
                'total_terlambat_menit' => $terlambat,
                'tanpa_keterangan'      => $alpa,
                'persentase_disiplin'   => $persenDisiplin,
            ]
        );

        return back()->with('success', 'Rekap presensi bulanan berhasil disimpan dan disinkronkan dengan data cuti.');
    }
}