@php
    $unitClaimsCollection = isset($unitClaims) ? collect($unitClaims) : collect();

    $unitSummary = $summary ?? [
        'total_pasien' => $unitClaimsCollection->count(),
        'terkumpul' => $unitClaimsCollection->whereIn('status', ['Terkumpul', 'Terverifikasi'])->count(),
        'belum_lengkap' => $unitClaimsCollection
            ->whereIn('status', ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'])
            ->count(),
        'belum_diserahkan' => $unitClaimsCollection->where('status', 'Siap Kumpul')->count(),
    ];
@endphp

<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
    <div
        class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 flex flex-col justify-between min-h-[126px]">
        <span class="text-xs font-bold text-slate-600">Total Kunjungan Unit</span>
        <div class="my-2 text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
            {{ number_format((int) ($unitSummary['total_pasien'] ?? 0), 0, ',', '.') }}
        </div>
        <span class="text-[11px] text-slate-400">Berkas terdaftar di unit</span>
    </div>

    <div
        class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 flex flex-col justify-between min-h-[126px]">
        <span class="text-xs font-bold text-slate-600">Berkas Terkumpul</span>
        <div class="my-2 text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
            {{ number_format((int) ($unitSummary['terkumpul'] ?? 0), 0, ',', '.') }}
        </div>
        <span class="text-[11px] font-semibold text-simincas-leaf">Terkirim &amp; terverifikasi</span>
    </div>

    <div
        class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 flex flex-col justify-between min-h-[126px]">
        <span class="text-xs font-bold text-slate-600">Belum Lengkap</span>
        <div class="my-2 text-2xl sm:text-[28px] font-extrabold text-amber-700 tracking-tight">
            {{ number_format((int) ($unitSummary['belum_lengkap'] ?? 0), 0, ',', '.') }}
        </div>
        <span class="text-[11px] text-amber-700/85">Perlu dilengkapi unit</span>
    </div>

    <div
        class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 flex flex-col justify-between min-h-[126px]">
        <span class="text-xs font-bold text-slate-600">Belum Diserahkan</span>
        <div class="my-2 text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
            {{ number_format((int) ($unitSummary['belum_diserahkan'] ?? 0), 0, ',', '.') }}
        </div>
        <span class="text-[11px] text-slate-400">Menunggu serah terima</span>
    </div>
</section>
