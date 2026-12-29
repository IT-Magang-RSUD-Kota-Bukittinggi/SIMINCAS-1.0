<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Verifikasi</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['pending'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Disetujui Bulan Ini</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['approved'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Perlu Revisi</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['rejected'] ?? 0 }}</div>
    </div>
</section>
