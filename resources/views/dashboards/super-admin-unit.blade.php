@extends('layouts.app')

@section('title', 'Monitoring & Pemeriksaan Berkas')
@section('page-title', 'Pemeriksaan Berkas')

@section('content')
    @php
        $monthCarbon = \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth();
        if (!empty($monthParam) && preg_match('/^\d{4}-\d{2}$/', (string) $monthParam)) {
            try {
                $monthCarbon = \Carbon\Carbon::createFromFormat(
                    'Y-m',
                    (string) $monthParam,
                    'Asia/Jakarta',
                )->startOfMonth();
            } catch (\Throwable) {
                $monthCarbon = \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth();
            }
        }

        $monthParam = $monthParam ?? $monthCarbon->format('Y-m');
        $monthLabel = $monthLabel ?? $monthCarbon->copy()->locale('id')->translatedFormat('F Y');
        $prevMonth = $prevMonth ?? $monthCarbon->copy()->subMonth()->format('Y-m');
        $nextMonth = $nextMonth ?? $monthCarbon->copy()->addMonth()->format('Y-m');
        $calendarDays = $calendarDays ?? [];
        $unitOptions = $unitOptions ?? collect();
        $claims = isset($claims) ? collect($claims) : collect();

        $countsByCategory = $countsByCategory ?? [
            'Semua' => 0,
            'Poli' => 0,
            'IGD' => 0,
            'Ranap' => 0,
        ];

        $categoryKey = $category ?? 'Semua';
        $categoryLabel = match ($categoryKey) {
            'Poli' => 'Poli (Rawat Jalan)',
            'Ranap' => 'Ranap (Rawat Inap)',
            'IGD' => 'IGD',
            default => 'Semua Unit',
        };

        $tabs = [
            [
                'key' => 'Semua',
                'label' => 'Semua Unit',
                'route' => 'super-admin.unit.index',
                'count' => $countsByCategory['Semua'] ?? 0,
            ],
            [
                'key' => 'Poli',
                'label' => 'Poli',
                'route' => 'super-admin.unit.poli',
                'count' => $countsByCategory['Poli'] ?? 0,
            ],
            [
                'key' => 'IGD',
                'label' => 'IGD',
                'route' => 'super-admin.unit.igd',
                'count' => $countsByCategory['IGD'] ?? 0,
            ],
            [
                'key' => 'Ranap',
                'label' => 'Rawat Inap',
                'route' => 'super-admin.unit.ranap',
                'count' => $countsByCategory['Ranap'] ?? 0,
            ],
        ];

        $statusBadgeMap = [
            'verified' => [
                'label' => 'Terverifikasi',
                'class' => 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300',
            ],
            'Terverifikasi' => [
                'label' => 'Terverifikasi',
                'class' => 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300',
            ],
            'submitted' => ['label' => 'Terkumpul', 'class' => 'bg-sky-100 text-sky-800 ring-1 ring-sky-300'],
            'Terkumpul' => ['label' => 'Terkumpul', 'class' => 'bg-sky-100 text-sky-800 ring-1 ring-sky-300'],
            'revision_needed' => [
                'label' => 'Perlu Revisi',
                'class' => 'bg-rose-100 text-rose-800 ring-1 ring-rose-300',
            ],
            'Perlu Revisi' => ['label' => 'Perlu Revisi', 'class' => 'bg-rose-100 text-rose-800 ring-1 ring-rose-300'],
            'Menunggu SEP' => [
                'label' => 'Menunggu SEP',
                'class' => 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
            ],
            'Belum Lengkap' => [
                'label' => 'Belum Lengkap',
                'class' => 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
            ],
        ];
    @endphp

    <div class="space-y-6">
        {{-- Header Monitoring + Tabs --}}
        <section class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-simincas-leaf">
                        Monitoring Pengumpulan
                    </span>
                    <h2 class="text-2xl font-extrabold text-simincas-forest tracking-tight mt-1">
                        Pengumpulan Berkas
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Kalender kunjungan dan pemeriksaan berkas untuk seluruh unit pelayanan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($tabs as $tab)
                        @php
                            $active = $categoryKey === $tab['key'];
                            $href = \Illuminate\Support\Facades\Route::has($tab['route']) ? route($tab['route']) : '#';
                        @endphp
                        <a href="{{ $href }}"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold border transition
                {{ $active
                    ? 'bg-simincas-forest text-white border-simincas-forest shadow-xs'
                    : 'bg-white text-slate-700 border-simincas-mist hover:bg-simincas-mist/50 hover:text-simincas-forest' }}">
                            <span>{{ $tab['label'] }}</span>
                            <span
                                class="px-1.5 py-0.5 rounded-full text-[10px] {{ $active ? 'bg-white/20 text-white' : 'bg-simincas-mist text-simincas-forest' }}">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Kalender Kunjungan berdampingan dengan Daftar Kunjungan --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <div class="xl:col-span-7 bg-white rounded-2xl border border-simincas-mist shadow-sm p-5">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-simincas-forest">Kalender Kunjungan</h3>
                        <p class="text-xs text-slate-500">Pilih tanggal untuk menampilkan kunjungan.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ request()->fullUrlWithQuery(['month' => $prevMonth, 'date' => null]) }}"
                            class="w-8 h-8 rounded-lg border border-simincas-mist flex items-center justify-center text-simincas-forest hover:bg-simincas-mist/60 transition"
                            aria-label="Bulan sebelumnya">&lsaquo;</a>
                        <span
                            class="px-3 py-1 rounded-lg bg-simincas-mist/50 text-xs font-bold text-simincas-forest min-w-[125px] text-center">
                            {{ $monthLabel }}
                        </span>
                        <a href="{{ request()->fullUrlWithQuery(['month' => $nextMonth, 'date' => null]) }}"
                            class="w-8 h-8 rounded-lg border border-simincas-mist flex items-center justify-center text-simincas-forest hover:bg-simincas-mist/60 transition"
                            aria-label="Bulan berikutnya">&rsaquo;</a>
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-slate-400 mb-2">
                    <div>Min</div>
                    <div>Sen</div>
                    <div>Sel</div>
                    <div>Rab</div>
                    <div>Kam</div>
                    <div>Jum</div>
                    <div>Sab</div>
                </div>

                <div class="grid grid-cols-7 gap-1.5">
                    @forelse ($calendarDays as $day)
                        @php
                            $isSelected = ($selectedDate ?? '') === ($day['date'] ?? '');
                            $hasIssue = ($day['issue'] ?? 0) > 0;
                            $hasTotal = ($day['total'] ?? 0) > 0;
                            $dayHref = request()->fullUrlWithQuery([
                                'month' => $monthParam,
                                'date' => $isSelected ? null : $day['date'] ?? null,
                            ]);
                        @endphp
                        <a href="{{ $dayHref }}"
                            class="min-h-[60px] rounded-xl p-1.5 border flex flex-col justify-between transition
                {{ $isSelected
                    ? 'bg-simincas-forest text-white border-simincas-forest ring-2 ring-simincas-sprout'
                    : ($day['in_month'] ?? false
                        ? 'bg-white border-simincas-mist/80 hover:border-simincas-leaf'
                        : 'bg-slate-50/70 border-slate-100 text-slate-300') }}">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span>{{ $day['day'] ?? '' }}</span>
                                @if ($hasIssue)
                                    <span
                                        class="w-2 h-2 rounded-full {{ $isSelected ? 'bg-rose-300' : 'bg-rose-500' }}"></span>
                                @elseif ($hasTotal)
                                    <span
                                        class="w-2 h-2 rounded-full {{ $isSelected ? 'bg-simincas-sprout' : 'bg-simincas-leaf' }}"></span>
                                @endif
                            </div>

                            @if ($hasTotal)
                                <div
                                    class="text-[10px] font-semibold leading-tight {{ $isSelected ? 'text-simincas-mist' : 'text-simincas-forest' }}">
                                    {{ $day['total'] }} kunj.
                                </div>
                            @endif
                        </a>
                    @empty
                        <div class="col-span-7 py-8 text-center text-xs text-slate-400">
                            Data kalender belum tersedia.
                        </div>
                    @endforelse
                </div>

                <div
                    class="mt-4 pt-3 border-t border-simincas-mist/60 flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span
                            class="w-2 h-2 rounded-full bg-simincas-leaf"></span> Ada kunjungan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        Perlu tindak lanjut</span>
                    <span class="inline-flex items-center gap-1.5"><span
                            class="w-2 h-2 rounded-full bg-simincas-forest"></span> Tanggal dipilih</span>
                </div>
            </div>

            <div class="xl:col-span-5 bg-white rounded-2xl border border-simincas-mist shadow-sm p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-simincas-forest">Daftar Kunjungan</h3>
                        <p class="text-xs text-slate-500">{{ $selectedDate ?? '' ?: 'Semua tanggal' }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-simincas-mist text-simincas-forest">
                        {{ $claims->count() }} kunjungan
                    </span>
                </div>

                <div class="space-y-2.5 max-h-[430px] overflow-y-auto pr-1">
                    @forelse ($claims as $claim)
                        @php
                            $st = $claim->status ?? 'Belum Lengkap';
                            $badgeMeta = $statusBadgeMap[$st] ?? [
                                'label' => $st,
                                'class' => 'bg-slate-100 text-slate-700 ring-1 ring-slate-300',
                            ];
                        @endphp
                        <div class="rounded-xl border border-simincas-mist/80 p-3 hover:bg-simincas-mist/20 transition">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-bold text-xs text-slate-900">{{ $claim->patient_name ?? '-' }}</div>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $badgeMeta['class'] }}">
                                    {{ $badgeMeta['label'] }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                {{ $claim->unit_name ?? $categoryLabel }} &bull; RM {{ $claim->no_rm ?? '-' }} &bull;
                                {{ $claim->service_date ?? '-' }}
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-slate-400">
                            Tidak ada kunjungan pada filter/tanggal ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Filter & Tabel Pemeriksaan Berkas --}}
        <section class="bg-white rounded-2xl border border-simincas-mist shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-simincas-mist flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-simincas-forest">Pemeriksaan Berkas — {{ $categoryLabel }}</h3>
                    <p class="text-xs text-slate-500">Status otomatis mengikuti SEP, checklist, pengumpulan, dan verifikasi.
                    </p>
                </div>
                <a href="{{ url()->current() }}"
                    class="px-3 py-1.5 rounded-xl border border-simincas-mist text-xs font-semibold text-simincas-forest hover:bg-simincas-mist/50">
                    Reset Filter
                </a>
            </div>

            <form method="GET" action="{{ url()->current() }}"
                class="px-5 py-3.5 bg-simincas-mist/25 border-b border-simincas-mist grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @if (!empty($monthParam))
                    <input type="hidden" name="month" value="{{ $monthParam }}">
                @endif
                <input type="date" name="date" value="{{ $selectedDate ?? '' }}"
                    class="rounded-xl border border-simincas-mist bg-white px-3 py-2 text-xs">
                <select name="status" class="rounded-xl border border-simincas-mist bg-white px-3 py-2 text-xs">
                    <option value="">(Semua Status)</option>
                    @foreach (['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi', 'Terkumpul', 'Terverifikasi', 'revision_needed', 'submitted', 'verified'] as $stOpt)
                        <option value="{{ $stOpt }}" @selected(($statusFilter ?? '') === $stOpt)>{{ $stOpt }}</option>
                    @endforeach
                </select>
                <select name="unit_id" class="rounded-xl border border-simincas-mist bg-white px-3 py-2 text-xs">
                    <option value="">(Semua unit)</option>
                    @foreach ($unitOptions as $u)
                        <option value="{{ $u->unit_id }}" @selected((string) ($unitFilter ?? '') === (string) $u->unit_id)>{{ $u->unit_name }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Nama, No. RM, SEP..."
                    class="rounded-xl border border-simincas-mist bg-white px-3 py-2 text-xs">
                <button type="submit"
                    class="rounded-xl bg-simincas-forest text-white text-xs font-bold px-4 py-2 hover:bg-[#37633D] transition">
                    Terapkan
                </button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[920px] text-sm">
                    <thead>
                        <tr
                            class="bg-simincas-mist/40 border-b border-simincas-mist text-xs uppercase text-simincas-forest">
                            <th class="py-3 px-4">Unit</th>
                            <th class="py-3 px-4">Pasien &amp; No. RM</th>
                            <th class="py-3 px-4">No. SEP</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Checklist</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($claims as $claim)
                            @php
                                $done = (int) ($claim->checklist_done ?? 0);
                                $totalChk = (int) ($claim->checklist_total ?? 0);
                                $st = $claim->status ?? 'Belum Lengkap';
                                $badgeMeta = $statusBadgeMap[$st] ?? [
                                    'label' => $st,
                                    'class' => 'bg-slate-100 text-slate-700 ring-1 ring-slate-300',
                                ];

                                $payload = [
                                    'claim_files_id' => $claim->claim_files_id ?? null,
                                    'patient_name' => $claim->patient_name ?? '-',
                                    'no_rm' => $claim->no_rm ?? '-',
                                    'no_sep' => $claim->no_sep ?? '',
                                    'unit_name' => $claim->unit_name ?? $categoryLabel,
                                    'service_date' => $claim->service_date ?? '-',
                                    'status' => $st,
                                    'general_note' => $claim->general_note ?? '',
                                    'checklist_done' => $done,
                                    'checklist_total' => $totalChk,
                                    'mark_received' => false,
                                    'received_label' => 'Belum dicatat penerimaannya',
                                    'action_url' => '#',
                                    'checklist_items' => [
                                        ['name' => 'SEP', 'checked' => !empty($claim->no_sep), 'note' => ''],
                                        ['name' => 'SBBK', 'checked' => false, 'note' => ''],
                                        ['name' => 'Resume / Asesmen Medis', 'checked' => false, 'note' => ''],
                                        ['name' => 'Hasil Penunjang', 'checked' => false, 'note' => ''],
                                    ],
                                ];
                            @endphp
                            <tr class="hover:bg-simincas-mist/20">
                                <td class="py-3 px-4 text-xs font-semibold">{{ $claim->unit_name ?? $categoryLabel }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900">{{ $claim->patient_name ?? '-' }}</div>
                                    <div class="text-xs font-mono text-slate-400">RM: {{ $claim->no_rm ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs">{{ $claim->no_sep ?: '(Belum Ada SEP)' }}</td>
                                <td class="py-3 px-4 text-xs">{{ $claim->service_date ?? '-' }}</td>
                                <td class="py-3 px-4 text-xs font-mono">{{ $done }}/{{ $totalChk }} item</td>
                                <td class="py-3 px-4">
                                    <span
                                        class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeMeta['class'] }}">
                                        {{ $badgeMeta['label'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @php
                                        $normalizedStatus = strtolower(trim((string) $st));
                                        $isVerified = in_array($normalizedStatus, ['verified', 'terverifikasi'], true);
                                        $payloadJson = json_encode(
                                            $payload,
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP,
                                        );
                                    @endphp

                                    @unless ($isVerified)
                                        <button type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('open-pemeriksaan-modal', { detail: {{ $payloadJson }} }))"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition shrink-0 cursor-pointer">
                                            <span>Tindakan</span>
                                        </button>
                                    @else
                                        <button type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('open-rincian-modal', { detail: {{ $payloadJson }} }))"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-simincas-mist bg-simincas-mist/40 hover:bg-simincas-mist text-simincas-forest text-xs font-bold transition shrink-0 cursor-pointer">
                                            <span>Rincian</span>
                                        </button>
                                    @endunless
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-xs text-slate-400">Belum ada data berkas
                                    untuk unit ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- File Modal Terpisah --}}
        @include('dashboards.partials.modal-pemeriksaan-berkas')
        @include('dashboards.partials.modal-rincian-berkas')

    </div>
@endsection
