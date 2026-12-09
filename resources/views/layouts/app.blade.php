<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'SIMPEG BKD Kota Mataram')</title>

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />

    <!-- Tailwind CSS & Konfigurasi Terpusat -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/tailwind-config.js') }}"></script>

    <!-- Alpine.js untuk Interaksi Modal & Tab (Tahap 6) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
        }
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { display: none; }
    </style>
    @stack('styles')
</head>
<body class="bg-surface font-body-md text-on-surface antialiased">

    @php
        $user = Auth::user();
        $userRole = $user->role->nama_role ?? 'Pegawai';
        $namaLengkap = $user->pegawai->nama_lengkap ?? $user->username_login ?? 'Pengguna SIMPEG';
        $nipDisplay = $user->username_login ?? '-';

        $alerts = $monitoringAlerts ?? [
            'total'   => 0,
            'kontrak' => 0,
            'kgb'     => 0,
            'kp'      => 0,
            'items'   => collect(),
        ];

        $notif = $smartNotifications ?? [
            'total'               => 0,
            'count_approval'      => 0,
            'count_tempo'         => 0,
            'count_info'          => 0,
            'has_approval_red_dot'=> false,
            'approval_items'      => collect(),
            'tempo_items'         => collect(),
            'info_items'          => collect(),
        ];

        $hasApprovalRedDot = !empty($notif['has_approval_red_dot']) || (($notif['count_approval'] ?? 0) > 0);

        $toneClasses = [
            'danger'  => 'bg-error-container text-on-error-container',
            'warning' => 'bg-amber-100 text-amber-800',
            'success' => 'bg-emerald-100 text-emerald-800',
            'primary' => 'bg-primary-container text-on-primary',
            'info'    => 'bg-secondary-container text-on-secondary-container',
        ];

        $isDashboardRoute = request()->routeIs('*.dashboard') || request()->routeIs('dashboard');
        $dashboardTingkat = request('tingkat', 'semua');
        $isMonitoringRoute = request()->routeIs('monitoring.*');
        $isPengembanganRoute = request()->routeIs('pengembangan.*');
        $isJabatanRoute = request()->routeIs('referensi.jabatan.*');
        $isTppRoute = request()->routeIs('referensi.tpp.*');
        $isOrganisasiRoute = request()->routeIs('referensi.organisasi.*');
    @endphp

    <!-- SIDEBAR -->
    <aside id="sidebar" class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between transition-transform duration-200 -translate-x-full lg:translate-x-0">
        <div class="flex flex-col overflow-y-auto">
            <!-- Brand Header -->
            <div class="h-16 px-space-md flex items-center justify-between bg-surface-container-low shrink-0">
                <div class="flex items-center gap-space-sm min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-primary-container flex items-center justify-center text-on-primary font-headline-sm font-bold shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-[20px] text-on-primary">account_balance</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-headline-sm text-headline-sm text-primary tracking-tight truncate leading-tight">SIMPEG BKD</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant truncate uppercase tracking-wider">Kota Mataram</span>
                    </div>
                </div>
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-1 rounded-lg text-on-surface-variant hover:bg-surface-container-high">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Label Kategori Menu -->
            <div class="px-space-md pt-space-md pb-space-xs">
                <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">
                    Menu {{ str_replace('_', ' ', $userRole) }}
                </span>
            </div>

            <!-- Navigasi Dinamis Berdasarkan Peran -->
            <nav class="px-space-sm flex flex-col gap-space-xs pb-space-md">

                {{-- 1. MENU DASHBOARD & BEZETTING (Sub-menu Bidang & Subbidang) --}}
                @if($userRole !== 'Pegawai')
                    <div class="flex flex-col gap-1">
                        <button type="button" onclick="toggleDashboardMenu()"
                                class="w-full flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ $isDashboardRoute ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <div class="flex items-center gap-space-sm min-w-0">
                                <span class="material-symbols-outlined text-[20px]">analytics</span>
                                <span class="truncate">Dashboard &amp; Bezetting</span>
                            </div>
                            <span id="dashboard-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-200 shrink-0 {{ $isDashboardRoute ? 'rotate-180' : '' }}">expand_more</span>
                        </button>

                        <div id="dashboard-submenu" class="{{ $isDashboardRoute ? 'flex' : 'hidden' }} flex-col gap-1 pl-4 pr-1 py-1">
                            <a href="{{ route('dashboard') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ $isDashboardRoute && $dashboardTingkat === 'semua' && !request('unit_id') ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Semua Unit / Rekap BKD</span>
                            </a>
                        </div>
                    </div>
                @endif

                {{-- 2. MENU PENGELOLAAN KEPEGAWAIAN (SuperAdmin, Operator_Kepegawaian, Pimpinan) --}}
                @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
                    <a href="{{ route('pegawai.index') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('pegawai.index', 'pegawai.store', 'pegawai.update', 'pegawai.archive', 'pegawai.restore', 'pegawai.force-delete', 'pegawai.efile.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">badge</span>
                        <span class="truncate">Data Induk &amp; e-File</span>
                    </a>

                    {{-- Dropdown / Sub-menu Monitoring Kontrak, KGB & KP --}}
                    <div class="flex flex-col gap-1">
                        <button type="button" onclick="toggleMonitoringMenu()"
                                class="w-full flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ $isMonitoringRoute ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <div class="flex items-center gap-space-sm min-w-0">
                                <span class="material-symbols-outlined text-[20px]">event_upcoming</span>
                                <span class="truncate">Kontrak, KGB &amp; KP</span>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                @if($alerts['total'] > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-error text-on-error font-label-sm text-[10px] font-bold">
                                        {{ $alerts['total'] }}
                                    </span>
                                @endif
                                <span id="monitoring-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-200 {{ $isMonitoringRoute ? 'rotate-180' : '' }}">expand_more</span>
                            </div>
                        </button>

                        <div id="monitoring-submenu" class="{{ $isMonitoringRoute ? 'flex' : 'hidden' }} flex-col gap-1 pl-4 pr-1 py-1">
                            <a href="{{ route('monitoring.kontrak.index') }}"
                               class="flex items-center justify-between px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('monitoring.kontrak.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Kontrak Kerja</span>
                                @if($alerts['kontrak'] > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('monitoring.kontrak.*') ? 'bg-on-primary text-primary' : 'bg-error-container text-on-error-container' }}">
                                        {{ $alerts['kontrak'] }}
                                    </span>
                                @endif
                            </a>

                            <a href="{{ route('monitoring.kgb.index') }}"
                               class="flex items-center justify-between px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('monitoring.kgb.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Monitoring KGB</span>
                                @if($alerts['kgb'] > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('monitoring.kgb.*') ? 'bg-on-primary text-primary' : 'bg-error-container text-on-error-container' }}">
                                        {{ $alerts['kgb'] }}
                                    </span>
                                @endif
                            </a>

                            <a href="{{ route('monitoring.kp.index') }}"
                               class="flex items-center justify-between px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('monitoring.kp.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Kenaikan Pangkat</span>
                                @if($alerts['kp'] > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('monitoring.kp.*') ? 'bg-on-primary text-primary' : 'bg-error-container text-on-error-container' }}">
                                        {{ $alerts['kp'] }}
                                    </span>
                                @endif
                            </a>
                        </div>
                    </div>
                @endif

                {{-- 3. MENU LAYANAN MANDIRI PEGAWAI (Khusus Pegawai - Dipilah per Status Kepegawaian) --}}
                @if($userRole === 'Pegawai')
                    @php
                        $statusPegawai = strtoupper(trim((string) ($user->pegawai->status_kepegawaian ?? '')));
                        $isPnsGroup = in_array($statusPegawai, ['PNS', 'CPNS'], true);
                        $isKontrakGroup = in_array($statusPegawai, [
                            'PPPK_PENUH',
                            'PPPK_PARUH',
                            'PPPK',
                            'PPPK PENUH WAKTU',
                            'PPPK PARUH WAKTU',
                            'KONTRAK',
                            'NON-ASN',
                            'NON ASN',
                            'PJLP',
                            'HONORER',
                        ], true);
                    @endphp

                    <a href="{{ route('pegawai.profil-saya') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('pegawai.profil-saya*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">folder_shared</span>
                        <span class="truncate">Profil &amp; e-File Saya</span>
                    </a>

                    @if($isKontrakGroup)
                        <a href="{{ route('monitoring.kontrak.index') }}"
                           class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('monitoring.kontrak.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="material-symbols-outlined text-[20px]">description</span>
                            <span class="truncate">Riwayat Kontrak Saya</span>
                        </a>
                    @endif

                    @if($isPnsGroup)
                        <a href="{{ route('monitoring.kgb.index') }}"
                           class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('monitoring.kgb.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="material-symbols-outlined text-[20px]">trending_up</span>
                            <span class="truncate">Riwayat KGB Saya</span>
                        </a>
                        <a href="{{ route('monitoring.kp.index') }}"
                           class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('monitoring.kp.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="material-symbols-outlined text-[20px]">military_tech</span>
                            <span class="truncate">Riwayat Pangkat Saya</span>
                        </a>
                    @endif

                    <a href="{{ route('penghasilan.slip-saya') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('penghasilan.slip-saya', 'penghasilan.show') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                        <span class="truncate">Slip TPP / Honor Saya</span>
                    </a>
                @endif

                {{-- 4. MENU OPERASIONAL HARIAN & PENGEMBANGAN KOMPETENSI (Semua Peran) --}}
                <a href="{{ route('cuti-presensi.index') }}"
                   class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('cuti-presensi.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                    <span class="material-symbols-outlined text-[20px]">date_range</span>
                    <span class="truncate">Cuti, Izin &amp; Presensi</span>
                </a>

                <a href="{{ route('sppd.index') }}"
                   class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('sppd.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                    <span class="material-symbols-outlined text-[20px]">flight_takeoff</span>
                    <span class="truncate">Perjalanan Dinas (SPPD)</span>
                </a>

                <a href="{{ route('model-dk.index') }}"
                   class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('model-dk.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                    <span class="material-symbols-outlined text-[20px]">family_restroom</span>
                    <span class="truncate">Daftar Keluarga (Model DK)</span>
                </a>

                {{-- Dropdown / Sub-menu Pengembangan Kompetensi --}}
                <div class="flex flex-col gap-1">
                    <button type="button" onclick="togglePengembanganMenu()"
                            class="w-full flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ $isPengembanganRoute ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <div class="flex items-center gap-space-sm min-w-0">
                            <span class="material-symbols-outlined text-[20px]">school</span>
                            <span class="truncate">Kompetensi &amp; IP ASN</span>
                        </div>
                        <span id="pengembangan-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-200 shrink-0 {{ $isPengembanganRoute ? 'rotate-180' : '' }}">expand_more</span>
                    </button>

                    <div id="pengembangan-submenu" class="{{ $isPengembanganRoute ? 'flex' : 'hidden' }} flex-col gap-1 pl-4 pr-1 py-1">
                        <a href="{{ route('pengembangan.tubel.index') }}"
                           class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('pengembangan.tubel.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="truncate">&bull; Tugas Belajar &amp; PG</span>
                        </a>

                        <a href="{{ route('pengembangan.jp.index') }}"
                           class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('pengembangan.jp.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="truncate">&bull; Pelatihan &amp; 20 JP</span>
                        </a>

                        <a href="{{ route('pengembangan.pendidikan.index') }}"
                           class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('pengembangan.pendidikan.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="truncate">&bull; Riwayat Pendidikan</span>
                        </a>
                    </div>
                </div>

                {{-- MENU PUSAT APPROVAL TERPADU --}}
                @if(!empty($canAccessApproval) && $canAccessApproval)
                    <a href="{{ route('approval.index') }}"
                       class="flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('approval.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <div class="flex items-center gap-space-sm min-w-0">
                            <span class="material-symbols-outlined text-[20px]">approval_delegation</span>
                            <span class="truncate">Pusat Approval</span>
                        </div>
                        @if(($activeApprovalCount ?? 0) > 0)
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full font-label-sm text-[10px] font-bold shrink-0 {{ request()->routeIs('approval.*') ? 'bg-on-primary text-primary' : 'bg-error text-on-error' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('approval.*') ? 'bg-red-600' : 'bg-white' }}"></span>
                                {{ $activeApprovalCount > 99 ? '99+' : $activeApprovalCount }}
                            </span>
                        @endif
                    </a>
                @endif

                {{-- 5. MENU KEUANGAN / TPP (SuperAdmin, Operator_Kepegawaian, Pimpinan) --}}
                @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
                    <a href="{{ route('penghasilan.index') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('penghasilan.index', 'penghasilan.show') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">payments</span>
                        <span class="truncate">Rekap TPP &amp; Honorarium</span>
                    </a>
                @endif

                {{-- 6. MENU MASTER REFERENSI BKN (SuperAdmin & Operator_Kepegawaian) --}}
                @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']))
                    <div class="px-space-sm pt-space-md pb-space-xs">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Master Referensi BKN</span>
                    </div>

                    {{-- Dropdown Sub-menu Master Jabatan --}}
                    <div class="flex flex-col gap-1">
                        <button type="button" onclick="toggleJabatanMenu()"
                                class="w-full flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ $isJabatanRoute ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <div class="flex items-center gap-space-sm min-w-0">
                                <span class="material-symbols-outlined text-[20px]">work</span>
                                <span class="truncate">Master Jabatan</span>
                            </div>
                            <span id="jabatan-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-200 {{ $isJabatanRoute ? 'rotate-180' : '' }}">expand_more</span>
                        </button>

                        <div id="jabatan-submenu" class="{{ $isJabatanRoute ? 'flex' : 'hidden' }} flex-col gap-1 pl-4 pr-1 py-1">
                            <a href="{{ route('referensi.jabatan.index', 'struktural') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->is('referensi/jabatan/struktural') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Jabatan Struktural</span>
                            </a>

                            <a href="{{ route('referensi.jabatan.index', 'fungsional') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->is('referensi/jabatan/fungsional') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Jabatan Fungsional</span>
                            </a>

                            <a href="{{ route('referensi.jabatan.index', 'pelaksana') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->is('referensi/jabatan/pelaksana') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Jabatan Pelaksana</span>
                            </a>

                            <a href="{{ route('referensi.jabatan.index', 'non-asn') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->is('referensi/jabatan/non-asn') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Jabatan Non-ASN</span>
                            </a>
                        </div>
                    </div>

                    {{-- Dropdown Sub-menu Master TPP --}}
                    <div class="flex flex-col gap-1">
                        <button type="button" onclick="toggleTppMenu()"
                                class="w-full flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ $isTppRoute ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <div class="flex items-center gap-space-sm min-w-0">
                                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                                <span class="truncate">Master TPP</span>
                            </div>
                            <span id="tpp-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-200 {{ $isTppRoute ? 'rotate-180' : '' }}">expand_more</span>
                        </button>

                        <div id="tpp-submenu" class="{{ $isTppRoute ? 'flex' : 'hidden' }} flex-col gap-1 pl-4 pr-1 py-1">
                            <a href="{{ route('referensi.tpp.kelas.index') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('referensi.tpp.kelas.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Pagu TPP per Kelas</span>
                            </a>

                            <a href="{{ route('referensi.tpp.komponen.index') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('referensi.tpp.komponen.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Komponen &amp; Persentase</span>
                            </a>

                            <a href="{{ route('referensi.tpp.potongan.index') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('referensi.tpp.potongan.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Ketentuan Potongan</span>
                            </a>
                        </div>
                    </div>

                    {{-- Dropdown Sub-menu Master Organisasi --}}
                    <div class="flex flex-col gap-1">
                        <button type="button" onclick="toggleOrganisasiMenu()"
                                class="w-full flex items-center justify-between px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ $isOrganisasiRoute ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <div class="flex items-center gap-space-sm min-w-0">
                                <span class="material-symbols-outlined text-[20px]">corporate_fare</span>
                                <span class="truncate">Master Organisasi</span>
                            </div>
                            <span id="organisasi-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-200 {{ $isOrganisasiRoute ? 'rotate-180' : '' }}">expand_more</span>
                        </button>

                        <div id="organisasi-submenu" class="{{ $isOrganisasiRoute ? 'flex' : 'hidden' }} flex-col gap-1 pl-4 pr-1 py-1">
                            <a href="{{ route('referensi.organisasi.unit-kerja.index') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('referensi.organisasi.unit-kerja.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Master Unit Kerja</span>
                            </a>

                            <a href="{{ route('referensi.organisasi.golongan.index') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('referensi.organisasi.golongan.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Master Golongan ASN</span>
                            </a>

                            <a href="{{ route('referensi.organisasi.pola-kerja.index') }}"
                               class="flex items-center px-space-md py-2 rounded-lg font-label-md text-label-md transition-all {{ request()->routeIs('referensi.organisasi.pola-kerja.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                                <span class="truncate">&bull; Master Pola Kerja</span>
                            </a>
                        </div>
                    </div>

                    {{-- Menu Master Pendidikan --}}
                    <a href="{{ route('referensi.pendidikan.index') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('referensi.pendidikan.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">menu_book</span>
                        <span class="truncate">Master Pendidikan</span>
                    </a>
                @endif

                {{-- 7. MENU ADMINISTRASI SISTEM (SuperAdmin & Operator_Kepegawaian) --}}
                @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']))
                    <div class="px-space-sm pt-space-md pb-space-xs">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Administrasi Sistem</span>
                    </div>

                    <a href="{{ route('administrasi.konfigurasi-approval.index') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('administrasi.konfigurasi-approval.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">account_tree</span>
                        <span class="truncate">Hierarki Approval</span>
                    </a>

                    <a href="{{ route('administrasi.hari-libur.index') }}"
                       class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('administrasi.hari-libur.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">event_busy</span>
                        <span class="truncate">Kalender Hari Libur</span>
                    </a>

                    @if($userRole === 'SuperAdmin')
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('admin.users.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="material-symbols-outlined text-[20px]">admin_panel_settings</span>
                            <span class="truncate">Manajemen Akun &amp; Peran</span>
                        </a>

                        <a href="{{ route('admin.audit-logs.index') }}"
                           class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl font-label-lg text-label-lg transition-all {{ request()->routeIs('admin.audit-logs.*') ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
                            <span class="material-symbols-outlined text-[20px]">history_edu</span>
                            <span class="truncate">Audit Logs Global</span>
                        </a>
                    @endif
                @endif
            </nav>
        </div>

        <!-- Status Integrasi Footer Sidebar -->
        <div class="p-space-md bg-surface-container-low shrink-0">
            <div class="p-space-sm rounded-lg bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] flex flex-col gap-space-xs">
                <div class="flex items-center justify-between">
                    <span class="font-label-sm text-label-sm text-on-surface-variant uppercase">Basis Data</span>
                    <span class="w-2 h-2 rounded-full bg-secondary"></span>
                </div>
                <span class="font-tabular-data text-tabular-data text-on-surface font-semibold">PostgreSQL 19 Aktif</span>
                <span class="font-body-sm text-body-sm text-outline text-[11px]">
                    Login: {{ $user->last_login ? \Carbon\Carbon::parse($user->last_login)->format('d M Y, H:i') : 'Baru saja' }}
                </span>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="lg:pl-64 flex flex-col min-h-screen">
        <!-- TOPBAR -->
        <header class="fixed top-0 left-0 lg:left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40">
            <div class="w-full h-16 px-space-md lg:px-gutter-desktop flex items-center justify-between">

                <!-- Kiri: Hamburger Mobile & Identitas Instansi -->
                <div class="flex items-center gap-space-md">
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-high">
                        <span class="material-symbols-outlined text-[22px]">menu</span>
                    </button>
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-primary text-[24px] hidden sm:inline">shield_person</span>
                        <div class="flex flex-col">
                            <h1 class="font-headline-sm text-headline-sm text-primary leading-tight font-bold">SIMPEG BKD KOTA MATARAM</h1>
                            <span class="font-label-sm text-label-sm text-on-surface-variant hidden sm:inline">Badan Keuangan Daerah Kota Mataram</span>
                        </div>
                    </div>
                    <div class="hidden xl:inline-flex items-center gap-space-xs px-space-sm py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary animate-pulse"></span>
                        <span>Peran: {{ $userRole }}</span>
                    </div>
                </div>

                <!-- Kanan: Pusat Notifikasi Lintas Modul (Semua Peran), Profil User & Logout -->
                <div class="flex items-center gap-space-sm md:gap-space-md">
                    <div class="relative" id="notification-wrapper">
                        <button type="button" id="notification-btn" onclick="toggleNotificationDropdown(event)"
                                title="Pusat Notifikasi & Peringatan SIMPEG"
                                class="relative p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]">notifications</span>

                            {{-- Titik merah utama muncul jika ada tugas/antrean approval yang belum selesai --}}
                            @if($hasApprovalRedDot)
                                <span title="Ada tugas approval yang belum selesai"
                                      class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-500 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-600 ring-2 ring-white"></span>
                                </span>
                            @elseif($notif['total'] > 0)
                                <span class="absolute top-1 right-1 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-amber-500 text-white font-label-sm text-[10px] font-bold shadow-sm">
                                    {{ $notif['total'] > 99 ? '99+' : $notif['total'] }}
                                </span>
                            @endif
                        </button>

                        <!-- Dropdown Panel Notifikasi Lintas Modul -->
                        <div id="notification-dropdown"
                             class="hidden absolute right-0 mt-2 w-80 sm:w-[420px] rounded-2xl bg-surface-container-lowest shadow-[0_8px_28px_rgba(0,0,0,0.14)] border border-outline-variant/40 overflow-hidden z-50">
                            <!-- Header Dropdown -->
                            <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant/30 flex items-center justify-between">
                                <div>
                                    <h3 class="font-label-lg text-label-lg text-on-surface font-bold">Pusat Notifikasi SIMPEG</h3>
                                    <p class="font-label-sm text-label-sm text-on-surface-variant">
                                        Peran: {{ str_replace('_', ' ', $userRole) }}
                                    </p>
                                </div>
                                @if($hasApprovalRedDot)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 font-label-sm text-[11px] font-bold">
                                        <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                        {{ $notif['count_approval'] }} Tugas Pending
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary font-label-sm text-[11px] font-bold">
                                        {{ $notif['total'] }} Pemberitahuan
                                    </span>
                                @endif
                            </div>

                            <!-- 3 Tab Navigasi Cepat -->
                            <div class="grid grid-cols-3 divide-x divide-outline-variant/30 bg-surface-container-lowest border-b border-outline-variant/30 text-center">
                                <button type="button" onclick="switchNotifTab('notif-tab-approval')" id="btn-notif-tab-approval"
                                        class="notif-tab-btn relative py-2.5 px-2 bg-primary-container/15 text-primary font-semibold transition-colors">
                                    @if($hasApprovalRedDot)
                                        <span title="Tugas approval belum selesai"
                                              class="absolute top-1.5 right-2 w-2.5 h-2.5 rounded-full bg-red-600 ring-2 ring-white"></span>
                                    @endif
                                    <span class="block font-tabular-data text-sm font-bold {{ $hasApprovalRedDot ? 'text-red-600' : '' }}">{{ $notif['count_approval'] }}</span>
                                    <span class="block font-label-sm text-[10px] uppercase tracking-wide">Approval &amp; Tugas</span>
                                </button>
                                <button type="button" onclick="switchNotifTab('notif-tab-tempo')" id="btn-notif-tab-tempo"
                                        class="notif-tab-btn py-2.5 px-2 text-on-surface-variant hover:bg-surface-container-high transition-colors">
                                    <span class="block font-tabular-data text-sm font-bold">{{ $notif['count_tempo'] }}</span>
                                    <span class="block font-label-sm text-[10px] uppercase tracking-wide">Jatuh Tempo &amp; JP</span>
                                </button>
                                <button type="button" onclick="switchNotifTab('notif-tab-info')" id="btn-notif-tab-info"
                                        class="notif-tab-btn py-2.5 px-2 text-on-surface-variant hover:bg-surface-container-high transition-colors">
                                    <span class="block font-tabular-data text-sm font-bold">{{ $notif['count_info'] }}</span>
                                    <span class="block font-label-sm text-[10px] uppercase tracking-wide">Info &amp; Status</span>
                                </button>
                            </div>

                            <!-- TAB 1: APPROVAL & TUGAS -->
                            <div id="notif-tab-approval" class="notif-tab-panel max-h-80 overflow-y-auto divide-y divide-outline-variant/20">
                                @forelse($notif['approval_items'] as $item)
                                    <a href="{{ $item['url'] }}" class="flex items-start gap-3 p-3.5 hover:bg-surface-container-high/60 transition-colors">
                                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                                        <span class="mt-0.5 px-2 py-0.5 rounded-md font-label-sm text-[10px] font-bold shrink-0 {{ $toneClasses[$item['tone']] ?? $toneClasses['danger'] }}">
                                            {{ $item['badge'] }}
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-label-md text-label-md text-on-surface font-semibold leading-snug">
                                                {{ $item['title'] }}
                                            </p>
                                            <p class="mt-0.5 font-body-sm text-xs text-on-surface-variant">
                                                {{ $item['subtitle'] }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full font-tabular-data text-[10px] font-semibold bg-red-50 text-red-700">
                                            {{ $item['time_tag'] }}
                                        </span>
                                    </a>
                                @empty
                                    <div class="py-8 px-4 text-center flex flex-col items-center gap-1">
                                        <span class="material-symbols-outlined text-secondary text-[28px]">task_alt</span>
                                        <span class="font-label-md text-on-surface font-medium">Tidak ada antrean approval / verifikasi</span>
                                        <span class="font-body-sm text-xs text-on-surface-variant">Semua tugas verifikasi Anda telah tertangani.</span>
                                    </div>
                                @endforelse
                            </div>

                            <!-- TAB 2: JATUH TEMPO & TARGET JP -->
                            <div id="notif-tab-tempo" class="notif-tab-panel hidden max-h-80 overflow-y-auto divide-y divide-outline-variant/20">
                                @forelse($notif['tempo_items'] as $item)
                                    <a href="{{ $item['url'] }}" class="flex items-start gap-3 p-3.5 hover:bg-surface-container-high/60 transition-colors">
                                        <span class="mt-0.5 px-2 py-0.5 rounded-md font-label-sm text-[10px] font-bold shrink-0 {{ $toneClasses[$item['tone']] ?? $toneClasses['warning'] }}">
                                            {{ $item['badge'] }}
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-label-md text-label-md text-on-surface font-semibold truncate">
                                                {{ $item['title'] }}
                                            </p>
                                            <p class="mt-0.5 font-body-sm text-xs text-on-surface-variant">
                                                {{ $item['subtitle'] }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full font-tabular-data text-[10px] font-semibold {{ ($item['tone'] === 'danger') ? 'bg-error text-on-error' : 'bg-surface-container-high text-on-surface-variant' }}">
                                            {{ $item['time_tag'] }}
                                        </span>
                                    </a>
                                @empty
                                    <div class="py-8 px-4 text-center flex flex-col items-center gap-1">
                                        <span class="material-symbols-outlined text-secondary text-[28px]">verified</span>
                                        <span class="font-label-md text-on-surface font-medium">Tidak ada jatuh tempo mendekat</span>
                                        <span class="font-body-sm text-xs text-on-surface-variant">Kontrak, KGB, KP, dan target 20 JP dalam batas aman.</span>
                                    </div>
                                @endforelse
                            </div>

                            <!-- TAB 3: INFO & STATUS -->
                            <div id="notif-tab-info" class="notif-tab-panel hidden max-h-80 overflow-y-auto divide-y divide-outline-variant/20">
                                @forelse($notif['info_items'] as $item)
                                    <a href="{{ $item['url'] }}" class="flex items-start gap-3 p-3.5 hover:bg-surface-container-high/60 transition-colors">
                                        <span class="mt-0.5 px-2 py-0.5 rounded-md font-label-sm text-[10px] font-bold shrink-0 {{ $toneClasses[$item['tone']] ?? $toneClasses['info'] }}">
                                            {{ $item['badge'] }}
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-label-md text-label-md text-on-surface font-semibold leading-snug">
                                                {{ $item['title'] }}
                                            </p>
                                            <p class="mt-0.5 font-body-sm text-xs text-on-surface-variant">
                                                {{ $item['subtitle'] }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full font-tabular-data text-[10px] font-semibold bg-surface-container-high text-on-surface-variant">
                                            {{ $item['time_tag'] }}
                                        </span>
                                    </a>
                                @empty
                                    <div class="py-8 px-4 text-center flex flex-col items-center gap-1">
                                        <span class="material-symbols-outlined text-secondary text-[28px]">notifications_paused</span>
                                        <span class="font-label-md text-on-surface font-medium">Belum ada pembaruan baru</span>
                                        <span class="font-body-sm text-xs text-on-surface-variant">Pembaruan status dokumen, SPPD, dan slip akan tampil di sini.</span>
                                    </div>
                                @endforelse
                            </div>

                            <!-- Footer Dropdown -->
                            <div class="px-4 py-2.5 bg-surface-container-low border-t border-outline-variant/30 flex items-center justify-between text-xs">
                                @if(!empty($canAccessApproval) && $canAccessApproval)
                                    <a href="{{ route('approval.index') }}" class="font-label-md text-primary font-semibold hover:underline">Pusat Approval</a>
                                @else
                                    <a href="{{ route('cuti-presensi.index') }}" class="font-label-md text-primary font-semibold hover:underline">Cuti &amp; Presensi</a>
                                @endif
                                <a href="{{ route('pengembangan.jp.index') }}" class="font-label-md text-primary font-semibold hover:underline">Logbook 20 JP</a>
                                @if($userRole === 'Pegawai')
                                    <a href="{{ route('penghasilan.slip-saya') }}" class="font-label-md text-primary font-semibold hover:underline">Slip TPP</a>
                                @else
                                    <a href="{{ route('monitoring.kgb.index') }}" class="font-label-md text-primary font-semibold hover:underline">Monitoring SDM</a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="h-6 w-px bg-outline-variant"></div>

                    <!-- Info Pengguna -->
                    <a href="{{ route('pegawai.profil-saya') }}" title="Buka Profil &amp; e-File Saya" class="flex items-center gap-space-sm hover:opacity-85 transition-opacity">
                        <div class="flex flex-col text-right hidden md:flex">
                            <span class="font-label-md text-label-md text-on-surface font-semibold truncate max-w-[160px]">{{ $namaLengkap }}</span>
                            <span class="font-label-sm text-label-sm text-on-surface-variant font-tabular-data">NIP. {{ $nipDisplay }}</span>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center shadow-sm text-on-primary font-label-sm">
                            {{ strtoupper(substr($namaLengkap, 0, 1)) }}
                        </div>
                    </a>

                    <!-- Tombol Logout -->
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" title="Keluar Aplikasi" class="p-2 rounded-xl text-error hover:bg-error-container hover:text-on-error-container transition-colors flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">logout</span>
                        </button>
                    </form>
                </div>

            </div>
        </header>

        <!-- KONTEN DINAMIS -->
        <main class="w-full pt-20 pb-8 px-space-md lg:px-gutter-desktop flex-1 bg-surface">
            @if(session('success'))
                <div class="mb-space-md p-space-md rounded-xl bg-secondary-container text-on-secondary-container font-label-md flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-xs font-bold">Tutup</button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-space-md p-space-md rounded-xl bg-error-container text-on-error-container font-label-md flex items-center justify-between">
                    <span>{{ session('error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-xs font-bold">Tutup</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-space-md p-space-md rounded-xl bg-error-container text-on-error-container font-label-md">
                    <div class="font-bold mb-1">Terjadi kesalahan validasi:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('-translate-x-full');
        }

        function toggleDashboardMenu() {
            const submenu = document.getElementById('dashboard-submenu');
            const chevron = document.getElementById('dashboard-chevron');
            if (submenu && chevron) {
                submenu.classList.toggle('hidden');
                submenu.classList.toggle('flex');
                chevron.classList.toggle('rotate-180');
            }
        }

        function toggleMonitoringMenu() {
            const submenu = document.getElementById('monitoring-submenu');
            const chevron = document.getElementById('monitoring-chevron');
            if (submenu && chevron) {
                submenu.classList.toggle('hidden');
                submenu.classList.toggle('flex');
                chevron.classList.toggle('rotate-180');
            }
        }

        function togglePengembanganMenu() {
            const submenu = document.getElementById('pengembangan-submenu');
            const chevron = document.getElementById('pengembangan-chevron');
            if (submenu && chevron) {
                submenu.classList.toggle('hidden');
                submenu.classList.toggle('flex');
                chevron.classList.toggle('rotate-180');
            }
        }

        function toggleJabatanMenu() {
            const submenu = document.getElementById('jabatan-submenu');
            const chevron = document.getElementById('jabatan-chevron');
            if (submenu && chevron) {
                submenu.classList.toggle('hidden');
                submenu.classList.toggle('flex');
                chevron.classList.toggle('rotate-180');
            }
        }

        function toggleTppMenu() {
            const submenu = document.getElementById('tpp-submenu');
            const chevron = document.getElementById('tpp-chevron');
            if (submenu && chevron) {
                submenu.classList.toggle('hidden');
                submenu.classList.toggle('flex');
                chevron.classList.toggle('rotate-180');
            }
        }

        function toggleOrganisasiMenu() {
            const submenu = document.getElementById('organisasi-submenu');
            const chevron = document.getElementById('organisasi-chevron');
            if (submenu && chevron) {
                submenu.classList.toggle('hidden');
                submenu.classList.toggle('flex');
                chevron.classList.toggle('rotate-180');
            }
        }

        function toggleNotificationDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('notification-dropdown');
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
        }

        function switchNotifTab(tabId) {
            document.querySelectorAll('.notif-tab-panel').forEach(el => el.classList.add('hidden'));
            const target = document.getElementById(tabId);
            if (target) target.classList.remove('hidden');

            document.querySelectorAll('.notif-tab-btn').forEach(btn => {
                btn.classList.remove('bg-primary-container/15', 'text-primary', 'font-semibold');
                btn.classList.add('text-on-surface-variant');
            });
            const activeBtn = document.getElementById('btn-' + tabId);
            if (activeBtn) {
                activeBtn.classList.add('bg-primary-container/15', 'text-primary', 'font-semibold');
                activeBtn.classList.remove('text-on-surface-variant');
            }
        }

        // Tutup dropdown notifikasi jika klik di luar panel
        document.addEventListener('click', function (event) {
            const wrapper = document.getElementById('notification-wrapper');
            const dropdown = document.getElementById('notification-dropdown');
            if (wrapper && dropdown && !wrapper.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>
    @stack('scripts')
</body>
</html>