<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pengajuan Aktif</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['my_pending'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Selesai / Disetujui</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['my_approved'] ?? 0 }}</div>
    </div>
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Draft</div>
        <div class="text-2xl font-bold text-slate-700 mt-1">{{ $stats['my_draft'] ?? 0 }}</div>
    </div>
</section>
