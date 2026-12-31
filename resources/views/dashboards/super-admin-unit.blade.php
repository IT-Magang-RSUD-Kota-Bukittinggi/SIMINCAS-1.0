@extends('layouts.app')

@section('title', 'Monitoring & Pemeriksaan Berkas')
@section('page-title', 'Pemeriksaan Berkas')

@section('content')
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
                        @php $count = (int) ($tab['count'] ?? 0); @endphp
                        <a href="{{ $tab['href'] }}"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold border transition
                {{ $tab['active']
                    ? 'bg-simincas-forest text-white border-simincas-forest shadow-xs'
                    : 'bg-white text-slate-700 border-simincas-mist hover:bg-simincas-mist/50 hover:text-simincas-forest' }}">
                            <span>{{ $tab['label'] }}</span>
                            @if ($count > 0)
                                <span
                                    class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $tab['active'] ? 'bg-rose-500 text-white' : 'bg-rose-100 text-rose-700 ring-1 ring-rose-300' }}">
                                    {{ $count }}
                                </span>
                            @endif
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
                        <a href="{{ $day['url'] }}" data-issue="{{ $day['issue'] }}"
                            @if ($day['box_style'] !== '') style="{{ $day['box_style'] }}" @endif
                            class="min-h-[60px] rounded-xl p-1.5 border flex flex-col justify-between transition {{ $day['box_class'] }}">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span>{{ $day['day'] }}</span>
                                @if ($day['has_total'])
                                    <span class="text-[9px] uppercase tracking-wide opacity-80">
                                        {{ $day['has_issue'] ? 'Belum' : 'OK' }}
                                    </span>
                                @endif
                            </div>

                            @if ($day['has_total'])
                                <div class="text-[10px] font-semibold leading-tight {{ $day['text_class'] }}">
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
                    <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Semua terverifikasi</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        Ada yang belum terverifikasi</span>
                    <span class="inline-flex items-center gap-1.5"><span
                            class="w-2 h-2 rounded-full bg-simincas-forest"></span> Tanggal dipilih</span>
                </div>
            </div>

            <div class="xl:col-span-5 bg-white rounded-2xl border border-simincas-mist shadow-sm p-5">

                @php
                    $unverifiedRows = collect($claimRows ?? [])->reject(function ($row) {
                        $key = strtolower(trim((string) ($row['status_key'] ?? '')));
                        if ($key === '') {
                            $key = \App\Support\ClaimStatus::normalize(data_get($row, 'raw.status', ''));
                        }
                        return !empty($row['is_verified']) || $key === 'terverifikasi';
                    });
                @endphp

                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-simincas-forest">Daftar Berkas yang Belum Terverifikasi</h3>
                        <p class="text-xs text-slate-500">
                            {{ ($selectedDate ?? '') !== '' ? $selectedDate : 'Semua tanggal' }}</p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-simincas-mist text-simincas-forest whitespace-nowrap shrink-0">
                        {{ $unverifiedRows->count() }} kunjungan
                    </span>
                </div>

                <div class="space-y-2.5 max-h-[430px] overflow-y-auto pr-1">
                    @forelse ($unverifiedRows as $row)
                        @php $claim = $row['raw']; @endphp
                        <div class="rounded-xl border border-simincas-mist/80 p-3 hover:bg-simincas-mist/20 transition">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-bold text-xs text-slate-900">{{ $claim->patient_name ?? '-' }}</div>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $row['badge_class'] }}">
                                    {{ $row['badge_label'] }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                {{ $claim->unit_name ?? $categoryLabel }} &bull; RM {{ $claim->no_rm ?? '-' }} &bull;
                                {{ $claim->service_date ?? '-' }}
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-slate-400">
                            Semua berkas pada filter/tanggal ini sudah terverifikasi.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Filter & Tabel Pemeriksaan Berkas --}}
        <section id="tabel-berkas" class="scroll-mt-20 bg-white rounded-2xl border border-simincas-mist shadow-sm overflow-hidden">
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
                    @foreach ($statusOptions as $stValue => $stText)
                        <option value="{{ $stValue }}" @selected(($statusFilter ?? '') === $stValue || ($currentStatusFilter === $stValue && ($statusFilter ?? '') !== ''))>
                            {{ $stText }}
                        </option>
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
                        @forelse ($claimRows as $row)
                            @php $claim = $row['raw']; @endphp
                            <tr class="hover:bg-simincas-mist/20">
                                <td class="py-3 px-4 text-xs font-semibold">{{ $claim->unit_name ?? $categoryLabel }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900">{{ $claim->patient_name ?? '-' }}</div>
                                    <div class="text-xs font-mono text-slate-400">RM: {{ $claim->no_rm ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs">{{ $claim->no_sep ?: '(Belum Ada SEP)' }}</td>
                                <td class="py-3 px-4 text-xs">{{ $claim->service_date ?? '-' }}</td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ $row['checklist_done'] }}/{{ $row['checklist_total'] }} item</td>
                                <td class="py-3 px-4">
                                    <span
                                        class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $row['badge_class'] }}">
                                        {{ $row['badge_label'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @unless ($row['is_verified'])
                                        <button type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('open-pemeriksaan-modal', { detail: {{ $row['payload_json'] }} }))"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition shrink-0 cursor-pointer">
                                            <span>Tindakan</span>
                                        </button>
                                    @else
                                        <button type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('open-rincian-modal', { detail: {{ $row['payload_json'] }} }))"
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

            @if ($claims instanceof \Illuminate\Pagination\LengthAwarePaginator && $claims->hasPages())
                @php
                    $appendAnchor = static function (?string $url): string {
                        if (! $url) {
                            return '#tabel-berkas';
                        }
                        return str_contains($url, '#') ? $url : $url . '#tabel-berkas';
                    };
                @endphp

                <div
                    class="px-4 sm:px-5 py-3.5 border-t border-simincas-mist/70 bg-simincas-mist/15 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="text-slate-500 text-center sm:text-left">
                        Menampilkan <span class="font-bold text-slate-800">{{ $claims->firstItem() }}</span>–<span
                            class="font-bold text-slate-800">{{ $claims->lastItem() }}</span>
                        dari <span class="font-bold text-slate-800">{{ $claims->total() }}</span> data (15 / halaman)
                    </div>

                    <div class="flex items-center justify-center sm:justify-end gap-1.5 flex-wrap">
                        @if ($claims->onFirstPage())
                            <span
                                class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white/60 text-slate-300 cursor-not-allowed">
                                Sebelumnya
                            </span>
                        @else
                            <a href="{{ $appendAnchor($claims->previousPageUrl()) }}"
                                class="px-3 py-1.5 rounded-xl border border-simincas-mist bg-white hover:bg-simincas-mist/40 text-simincas-forest font-bold transition">
                                Sebelumnya
                            </a>
                        @endif

                        @foreach ($claims->getUrlRange(max(1, $claims->currentPage() - 2), min($claims->lastPage(), $claims->currentPage() + 2)) as $page => $url)
                            @if ($page === $claims->currentPage())
                                <span class="px-3 py-1.5 rounded-xl bg-simincas-forest text-white font-bold shadow-xs">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $appendAnchor($url) }}"
                                    class="px-3 py-1.5 rounded-xl border border-simincas-mist bg-white hover:bg-simincas-mist/40 text-slate-700 font-semibold transition">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        @if ($claims->hasMorePages())
                            <a href="{{ $appendAnchor($claims->nextPageUrl()) }}"
                                class="px-3 py-1.5 rounded-xl border border-simincas-mist bg-white hover:bg-simincas-mist/40 text-simincas-forest font-bold transition">
                                Berikutnya
                            </a>
                        @else
                            <span
                                class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white/60 text-slate-300 cursor-not-allowed">
                                Berikutnya
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (window.location.hash === '#tabel-berkas') {
                    const target = document.getElementById('tabel-berkas');
                    if (target) {
                        target.scrollIntoView({ behavior: 'instant', block: 'start' });
                    }
                }
            });
        </script>

        {{-- File Modal Terpisah --}}
        @include('dashboards.partials.modal-pemeriksaan-berkas')
        @include('dashboards.partials.modal-rincian-berkas')
    </div>
@endsection
