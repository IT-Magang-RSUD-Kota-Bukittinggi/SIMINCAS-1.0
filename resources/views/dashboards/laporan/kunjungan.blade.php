@extends('layouts.app')
@section('title', 'Laporan per Kunjungan Pasien — SIMINCAS')
@section('content')
<div class="space-y-5">
    <div><p class="text-[11px] font-bold uppercase tracking-wider text-simincas-leaf">Laporan SIMINCAS</p><h1 class="mt-1 text-2xl font-extrabold text-simincas-forest">Laporan Pengumpulan per Kunjungan Pasien</h1><p class="text-sm text-slate-500">Daftar pasien dikelompokkan menurut jenis unit, kemudian unit pelayanan.</p></div>
    <nav class="flex flex-wrap gap-2"><a class="rounded-xl border bg-white px-4 py-2 text-sm font-semibold" href="{{ route($routePrefix.'.laporan.unit', request()->query()) }}">Pengumpulan per Unit</a><a class="rounded-xl bg-simincas-forest px-4 py-2 text-sm font-semibold text-white" href="{{ route($routePrefix.'.laporan.kunjungan', request()->query()) }}">Pengumpulan per Kunjungan Pasien</a></nav>
    <form method="GET" class="grid gap-3 rounded-2xl border border-simincas-mist bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
        <label class="text-xs font-semibold text-slate-600">Unit<select name="unit_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua unit</option>@foreach($units as $u)<option value="{{ $u->unit_id }}" @selected(($filters['unit_id'] ?? '') == $u->unit_id)>{{ $u->unit_name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-600">Cari nama / No. RM / SEP<input name="q" value="{{ $filters['q'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm" placeholder="Ketik kata kunci"></label>
        <label class="text-xs font-semibold text-slate-600">Status<select name="status" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua status</option>@foreach($statuses as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-600">Tanggal mulai<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label>
        <label class="text-xs font-semibold text-slate-600">Tanggal akhir<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label>
        <div class="flex items-end gap-2"><button class="flex-1 rounded-xl bg-simincas-forest px-4 py-2 text-sm font-bold text-white">Terapkan</button><a href="{{ route($routePrefix.'.laporan.kunjungan') }}" class="rounded-xl border px-4 py-2 text-sm">Reset</a></div>
    </form>
    @foreach(['rawat_jalan'=>'Rawat Jalan','rawat_inap'=>'Rawat Inap','igd'=>'IGD'] as $key=>$label)
        @php $items = $byCategory->get($key, collect())->groupBy('unit_name'); @endphp
        <section class="overflow-hidden rounded-2xl border border-simincas-mist bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-simincas-mist bg-simincas-mist/30 px-5 py-4"><h2 class="font-extrabold text-simincas-forest">{{ $label }}</h2><span class="rounded-full bg-white px-3 py-1 text-xs font-bold">{{ $byCategory->get($key, collect())->count() }} kunjungan</span></header>
            @forelse($items as $unitName=>$claims)
            <div class="border-b last:border-b-0">
                <div class="flex items-center justify-between bg-slate-50 px-5 py-3"><h3 class="text-sm font-bold text-slate-700">{{ $unitName }}</h3><span class="text-xs text-slate-500">{{ $claims->count() }} pasien</span></div>
                <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-sm"><thead class="text-left text-xs text-slate-400"><tr><th class="px-5 py-2">Tanggal</th><th class="px-5 py-2">Pasien / No. RM</th><th class="px-5 py-2">No. SEP</th><th class="px-5 py-2">Checklist</th><th class="px-5 py-2">Status</th></tr></thead><tbody class="divide-y">
                @foreach($claims as $claim)<tr><td class="px-5 py-3">{{ $claim->service_date }}</td><td class="px-5 py-3"><div class="font-semibold">{{ $claim->patient_name }}</div><div class="text-xs text-slate-400">RM {{ $claim->no_rm }}</div></td><td class="px-5 py-3">{{ $claim->no_sep ?: '-' }}</td><td class="px-5 py-3">{{ $claim->checklist_done }}/{{ $claim->checklist_total }} ({{ $claim->percentage }}%)</td><td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $claim->is_complete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $claim->is_complete ? 'Lengkap' : 'Perlu Tindak Lanjut' }}</span></td></tr>@endforeach
                </tbody></table></div>
            </div>
            @empty <div class="p-6 text-center text-sm text-slate-400">Tidak ada kunjungan pada jenis unit ini.</div> @endforelse
        </section>
    @endforeach
    <div>{{ $paginator->links() }}</div>
</div>
@endsection
