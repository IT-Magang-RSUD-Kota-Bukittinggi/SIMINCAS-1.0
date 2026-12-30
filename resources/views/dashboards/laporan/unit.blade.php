@extends('layouts.app')
@section('title', 'Laporan Pengumpulan per Unit — SIMINCAS')
@section('content')
<div class="space-y-5">
    <section class="flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-[11px] font-bold uppercase tracking-wider text-simincas-leaf">Laporan SIMINCAS</p>
            <h1 class="mt-1 text-2xl font-extrabold text-simincas-forest">Laporan Pengumpulan Berkas</h1>
            <p class="mt-1 text-sm text-slate-500">Rekap kelengkapan checklist dokumen berdasarkan jenis unit dan unit pelayanan.</p></div>
        <div class="flex gap-2"><a href="{{ route($routePrefix.'.laporan.export', request()->query()) }}" class="rounded-xl border border-simincas-mist bg-white px-4 py-2 text-sm font-semibold">Export CSV</a><button onclick="window.print()" class="rounded-xl bg-simincas-forest px-4 py-2 text-sm font-semibold text-white">Cetak</button></div>
    </section>
    <nav class="flex flex-wrap gap-2"><a class="rounded-xl bg-simincas-forest px-4 py-2 text-sm font-semibold text-white" href="{{ route($routePrefix.'.laporan.unit', request()->query()) }}">Pengumpulan per Unit</a><a class="rounded-xl border bg-white px-4 py-2 text-sm font-semibold" href="{{ route($routePrefix.'.laporan.kunjungan', request()->query()) }}">Pengumpulan per Kunjungan Pasien</a></nav>

    <form method="GET" class="rounded-2xl border border-simincas-mist bg-white p-4 shadow-sm">
        <div class="mb-3 flex justify-between"><h2 class="font-bold text-slate-800">Filter Laporan</h2><a class="text-sm text-simincas-forest" href="{{ route($routePrefix.'.laporan.unit') }}">Reset</a></div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label class="text-xs font-semibold text-slate-600">Unit<select name="unit_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua unit</option>@foreach($units as $unit)<option value="{{ $unit->unit_id }}" @selected(($filters['unit_id'] ?? '') == $unit->unit_id)>{{ $unit->unit_name }}</option>@endforeach</select></label>
            <label class="text-xs font-semibold text-slate-600">Tanggal mulai<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label>
            <label class="text-xs font-semibold text-slate-600">Tanggal akhir<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label>
            <label class="text-xs font-semibold text-slate-600">Status<select name="status" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua status</option>@foreach($statuses as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <div class="flex items-end"><button class="w-full rounded-xl bg-simincas-forest px-4 py-2 text-sm font-bold text-white">Terapkan Filter</button></div>
        </div>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([['Unit terdata',$stats['units']],['Total kunjungan',$stats['total']],['Kunjungan lengkap',$stats['complete']],['Kelengkapan',$stats['percentage'].'%']] as $card)
        <div class="rounded-2xl border border-simincas-mist bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">{{ $card[0] }}</p><p class="mt-2 text-3xl font-extrabold text-simincas-forest">{{ $card[1] }}</p></div>
        @endforeach
    </div>

    @foreach(['rawat_jalan'=>'Rawat Jalan','rawat_inap'=>'Rawat Inap','igd'=>'IGD'] as $key=>$label)
        @php $section = $groups->get($key); @endphp
        <section class="overflow-hidden rounded-2xl border border-simincas-mist bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-simincas-mist bg-simincas-mist/30 px-5 py-4">
                <div><h2 class="font-extrabold text-simincas-forest">{{ $label }}</h2><p class="text-xs text-slate-500">Daftar unit pelayanan {{ strtolower($label) }}</p></div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-simincas-forest">{{ $section['units']->count() }} unit</span>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="p-4">Nama Unit</th><th class="p-4 text-center">Dikumpulkan</th><th class="p-4 text-center">Lengkap</th><th class="p-4 text-center">Kurang</th><th class="p-4">Kelengkapan</th><th class="p-4">Status</th><th class="p-4"></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse($section['units'] as $unit)
                    <tr><td class="p-4"><div class="font-bold">{{ $unit->unit_name }}</div><div class="text-xs text-slate-400">{{ $unit->unit_type }}</div></td>
                        <td class="p-4 text-center">{{ $unit->total }}</td><td class="p-4 text-center font-bold text-emerald-700">{{ $unit->complete }}</td><td class="p-4 text-center text-amber-700">{{ $unit->missing }}</td>
                        <td class="p-4"><div class="flex items-center gap-2"><span class="w-10 font-semibold">{{ $unit->percentage }}%</span><div class="h-2 flex-1 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $unit->percentage >= 90 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width:{{ $unit->percentage }}%"></div></div></div></td>
                        <td class="p-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $unit->status_label === 'Baik' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $unit->status_label }}</span></td>
                        <td class="p-4"><a class="font-bold text-simincas-forest hover:underline" href="{{ route($routePrefix.'.laporan.detail-unit', array_merge(['unit'=>$unit->unit_id], request()->query())) }}">Rincian →</a></td></tr>
                    @empty <tr><td colspan="7" class="p-7 text-center text-slate-400">Belum ada data pada jenis unit ini.</td></tr> @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
<style>@media print { aside, form, nav, button {display:none!important} body{background:#fff!important} main{max-width:none!important} }</style>
@endsection
