<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Akun Aktif</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['total_users'] ?? 0 }}</div>
        <div class="text-xs text-simincas-leaf mt-1">Pegawai & Administrator</div>
    </div>
    <div class="bg-white border border-simincas-mist rounded-2xl p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unit Kerja</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['total_units'] ?? 0 }}</div>
        <div class="text-xs text-simincas-leaf mt-1">Master unit terdaftar</div>
    </div>
    <div class="bg-white border border-simincas-mist rounded-2xl p-5 sm:col-span-2 lg:col-span-1">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Aktivitas Hari Ini</div>
        <div class="text-2xl font-bold text-simincas-forest mt-1">{{ $stats['logs_today'] ?? 0 }}</div>
        <div class="text-xs text-simincas-leaf mt-1">Tercatat di audit log</div>
    </div>
</section>
