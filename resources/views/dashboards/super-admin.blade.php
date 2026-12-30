@extends('layouts.app')

@php
    $isCasemixDash = ($role ?? '') === 'admin_casemix';
    $dashRoleTitle = $isCasemixDash ? 'Admin Casemix' : 'Super Admin';
@endphp
@section('title', 'Dashboard ' . $dashRoleTitle . ' — SIMINCAS') @section('page-title', 'Dashboard ' . $dashRoleTitle)

@section('content')
    @php
        $user = auth()->user();

        $summary = $summary ?? [
            'total_pasien' => 0,
            'poli' => 0,
            'ranap' => 0,
            'igd' => 0,
            'terkumpul' => 0,
            'belum_lengkap' => 0,
            'belum_diserahkan' => 0,
        ];

        $activities = $activities ?? [];
        $feedbacks = $feedbacks ?? [];

        $deadlineIso = $deadlineAt ?? now('Asia/Jakarta')->setTime(16, 0, 0)->toIso8601String();
        $deadlineLabel =
            $deadlineLabel ??
            \Carbon\Carbon::parse($deadlineIso)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d M Y, H:i') .
                ' WIB';
    @endphp

    <div class="space-y-6"> {{-- 1. Header Sapaan + Jam, Tanggal & Countdown Batas Pengumpulan --}} <section x-data="window.simincasHeroClock('{{ $deadlineIso }}')" x-init="init()"
            class="rounded-2xl bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="min-w-0"> <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-simincas-mist text-simincas-forest">
                    {{ $dashRoleTitle }} </span>
                <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-tight mt-2"> Selamat Datang,
                    {{ $user->full_name ?? ($user->name ?? 'Admin') }} </h2>
                <p class="text-sm text-simincas-mist mt-1"> Sistem Monitoring & Pengumpulan Berkas Casemix RSUD Kota
                    Bukittinggi </p>
            </div>

            <div
                class="rounded-xl bg-black/15 border border-white/15 px-4 py-3 text-left lg:text-right shrink-0 min-w-[240px]">

                <div class="mt-1.5 flex items-center lg:justify-end gap-2">
                    <span
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide"
                        :class="badgeClass" x-text="statusLabel"></span>
                    <span class="font-mono text-sm font-extrabold tracking-tight text-white tabular-nums"
                        x-text="countdownText"></span>
                </div>

                <div class="text-[11px] text-simincas-mist/90 mt-1">
                    Batas pengumpulan: {{ $deadlineLabel }}
                </div>
            </div>
        </section>

        {{-- 2. Pemberitahuan & Umpan Balik Casemix --}}
        <section class="bg-white rounded-2xl border border-rose-200/80 shadow-sm overflow-hidden">
            <div
                class="px-5 py-4 bg-rose-50/70 border-b border-rose-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-rose-950">Pemberitahuan &amp; Umpan Balik Casemix</h3>
                        <p class="text-xs text-rose-700">Semua kunjungan pasien dari seluruh unit yang memerlukan tindak
                            lanjut.</p>
                    </div>
                </div>
                <span class="self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold bg-rose-200 text-rose-900">
                    {{ count($feedbacks) }} Perlu Tindak Lanjut
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($feedbacks as $fb)
                    <div
                        class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $fb['nama'] ?? '-' }}
                                <span class="text-xs font-mono font-normal text-slate-500">&bull; RM
                                    {{ $fb['rm'] ?? '-' }}</span>
                            </p>
                            <p class="text-xs text-rose-700 mt-1">
                                {{ $fb['unit'] ?? '-' }} &bull; {{ $fb['status'] ?? 'Perlu Revisi' }} —
                                {{ $fb['pesan'] ?? '-' }}
                            </p>
                            <p class="text-[11px] text-slate-400 mt-1">
                                Tanggal kunjungan: {{ $fb['tanggal'] ?? '-' }}
                            </p>
                        </div>
                        <a href="{{ $fb['url'] ?? '#' }}"
                            class="self-start sm:self-center px-3.5 py-2 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-semibold transition shrink-0">
                            Lihat &amp; Tindak Lanjut
                        </a>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs font-semibold text-simincas-forest bg-simincas-mist/30">
                        Tidak ada kunjungan bermasalah. Semua berkas telah lengkap atau terverifikasi.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- 3. Kunjungan Hari ini --}}
        <section class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 sm:p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-base font-bold text-simincas-forest">Kunjungan Hari ini</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pembaruan status kunjungan dan pengumpulan berkas lintas unit.
                    </p>
                </div>
                <button type="button" onclick="window.location.reload()" title="Segarkan Aktivitas"
                    class="p-2 rounded-xl border border-simincas-mist text-simincas-forest hover:bg-simincas-mist/60 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4">
                @forelse ($activities as $item)
                    @php
                        $status = $item['status'] ?? 'Belum Lengkap';
                        $isRevision = in_array($status, ['Perlu Revisi', 'revision_needed'], true);
                        $isIssue = in_array(
                            $status,
                            ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi', 'revision_needed'],
                            true,
                        );
                        $dotClass = $isRevision
                            ? 'bg-rose-600 ring-rose-100'
                            : ($isIssue
                                ? 'bg-amber-500 ring-amber-100'
                                : 'bg-simincas-leaf ring-simincas-mist');
                    @endphp
                    <div
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 border-b border-simincas-mist/70 last:border-0 last:pb-0">
                        <div class="flex items-start gap-3">
                            <span class="w-2.5 h-2.5 rounded-full {{ $dotClass }} mt-1.5 shrink-0 ring-4"></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $item['unit'] ?? '-' }} — {{ $item['nama'] ?? '-' }}
                                    <span class="font-normal text-slate-500">({{ $status }})</span>
                                </p>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    RM {{ $item['rm'] ?? '-' }} &bull; {{ $item['tanggal'] ?? '-' }}
                                </p>
                            </div>
                        </div>
                        <a href="{{ $item['url'] ?? '#' }}"
                            class="self-start sm:self-center text-xs font-bold text-simincas-forest hover:text-simincas-leaf hover:underline pl-6 sm:pl-0">
                            Lihat berkas
                        </a>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">Belum ada aktivitas kunjungan terbaru.</p>
                @endforelse
            </div>
        </section>

        {{-- 4. 4-Column Summary Metric Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div
                class="bg-white rounded-2xl border border-simincas-mist hover:border-simincas-leaf shadow-sm p-5 transition flex flex-col justify-between min-h-[138px]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">Total Pasien</span>
                    <span class="w-9 h-9 rounded-xl bg-simincas-mist text-simincas-forest flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                </div>
                <div class="my-2">
                    <span class="text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
                        {{ number_format((int) ($summary['total_pasien'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="text-[11px] font-semibold text-simincas-leaf">
                    Poli: {{ $summary['poli'] ?? 0 }} &bull; Ranap: {{ $summary['ranap'] ?? 0 }} &bull; IGD:
                    {{ $summary['igd'] ?? 0 }}
                </div>
            </div>

            <div
                class="bg-white rounded-2xl border border-simincas-mist hover:border-simincas-leaf shadow-sm p-5 transition flex flex-col justify-between min-h-[138px]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">Total Berkas Terkumpul</span>
                    <span
                        class="w-9 h-9 rounded-xl bg-simincas-sprout/40 text-simincas-forest flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="my-2">
                    <span class="text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
                        {{ number_format((int) ($summary['terkumpul'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="text-[11px] font-medium text-slate-400">
                    Terverifikasi sistem Casemix
                </div>
            </div>

            <div
                class="bg-white rounded-2xl border border-simincas-mist hover:border-amber-300 shadow-sm p-5 transition flex flex-col justify-between min-h-[138px]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">Berkas Belum Lengkap</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </span>
                </div>
                <div class="my-2">
                    <span class="text-2xl sm:text-[28px] font-extrabold text-amber-700 tracking-tight">
                        {{ number_format((int) ($summary['belum_lengkap'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="text-[11px] font-semibold text-amber-700/90 flex items-center gap-1">
                    <span>Perlu tindak lanjut unit</span>
                    <span>&rarr;</span>
                </div>
            </div>

            <div
                class="bg-white rounded-2xl border border-simincas-mist hover:border-simincas-leaf shadow-sm p-5 transition flex flex-col justify-between min-h-[138px]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">Berkas Belum Diserahkan</span>
                    <span
                        class="w-9 h-9 rounded-xl bg-simincas-leaf/20 text-simincas-forest flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="my-2">
                    <span class="text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
                        {{ number_format((int) ($summary['belum_diserahkan'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="text-[11px] font-medium text-slate-400">
                    Menunggu serah terima rekam medis
                </div>
            </div>
        </section>

    </div>

<script>
    window.simincasHeroClock = window.simincasHeroClock || function(deadlineIso) {
        return {
            deadlineMs: Date.parse(deadlineIso) || Date.now(),
            dateText: '',
            timeText: '--:--:-- WIB',
            countdownText: '00j 00m 00d',
            statusLabel: 'Sisa Waktu',
            badgeClass: 'bg-simincas-mist text-simincas-forest',
            timerId: null,

            init() {
                this.tick();
                if (this.timerId) clearInterval(this.timerId);
                this.timerId = setInterval(() => this.tick(), 1000);
            },

            tick() {
                const now = new Date();

                this.dateText = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    weekday: 'short',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                }).format(now);

                this.timeText = new Intl.DateTimeFormat('en-GB', {
                    timeZone: 'Asia/Jakarta',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                }).format(now) + ' WIB';

                const diff = this.deadlineMs - now.getTime();
                const isExpired = diff <= 0;
                const absSec = Math.floor(Math.abs(diff) / 1000);

                const days = Math.floor(absSec / 86400);
                const hours = Math.floor((absSec % 86400) / 3600);
                const minutes = Math.floor((absSec % 3600) / 60);
                const seconds = absSec % 60;

                const pad = (n) => String(n).padStart(2, '0');
                const formatted = days > 0 ?
                    `${days}h ${pad(hours)}j ${pad(minutes)}m ${pad(seconds)}d` :
                    `${pad(hours)}j ${pad(minutes)}m ${pad(seconds)}d`;

                if (isExpired) {
                    this.statusLabel = 'Lewat Batas';
                    this.badgeClass = 'bg-rose-200 text-rose-900';
                    this.countdownText = `-${formatted}`;
                } else if (diff <= 2 * 3600 * 1000) {
                    this.statusLabel = 'Segera Berakhir';
                    this.badgeClass = 'bg-amber-200 text-amber-950';
                    this.countdownText = formatted;
                } else {
                    this.statusLabel = 'Sisa Waktu';
                    this.badgeClass = 'bg-simincas-mist text-simincas-forest';
                    this.countdownText = formatted;
                }
            },
        };
    };
</script> @endsection
