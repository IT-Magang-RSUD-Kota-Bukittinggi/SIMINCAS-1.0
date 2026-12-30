@extends('layouts.app')
@section('title', 'Rincian Unit — SIMINCAS')
@section('content')
<div class="space-y-5">
    <a href="{{ route($routePrefix.'.laporan.unit', request()->query()) }}" class="text-sm font-semibold text-simincas-forest">← Kembali ke laporan per unit</a>
    <header class="flex flex-wrap items-start justify-between gap-3"><div><h1 class="text-xl font-extrabold text-slate-900">Rincian — {{ $unitRow->unit_name }}</h1><p class="text-sm text-slate-500">Jenis: {{ $unitRow->unit_type }}@if(!empty($unitRow->pic_name)) • PIC: {{ $unitRow->pic_name }}@endif</p></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">{{ $summary['percentage'] >= 90 ? 'Baik' : 'Perlu Tindak Lanjut' }}</span></header>
    <div class="grid gap-3 grid-cols-2 lg:grid-cols-5">
        @foreach([
            ['Dikumpulkan',$summary['total'],'border-slate-200 bg-slate-50'],
            ['Lengkap',$summary['complete'],'border-emerald-200 bg-emerald-50/60'],
            ['Kurang',$summary['missing'],'border-amber-200 bg-amber-50/60'],
            ['Kelengkapan',$summary['percentage'].'%','border-teal-200 bg-teal-50/60'],
            ['Catatan Kendala',$issueCount,'border-rose-200 bg-rose-50/60']
        ] as $card)
        <div class="rounded-2xl border {{ $card[2] }} p-4"><p class="text-xs text-slate-500">{{ $card[0] }}</p><p class="mt-1 text-2xl font-extrabold text-slate-800">{{ $card[1] }}</p></div>
        @endforeach
    </div>
    @if($issueCount)
    <section class="rounded-2xl border border-rose-200 bg-rose-50/50 p-4"><div class="flex items-center justify-between gap-2"><h2 class="text-sm font-bold text-rose-800">Ringkasan Catatan Kendala Dokumen</h2><span class="text-xs font-semibold text-rose-700">{{ $issueCount }} kendala/catatan</span></div>
        @foreach($issues->take(8) as $issue)<p class="mt-2 text-sm text-slate-700"><b>{{ $issue->document_name }}:</b> {{ $issue->missing_reason }}</p>@endforeach
    </section>
    @endif
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2"><div><h2 class="font-bold text-slate-800">Daftar Pasien & Checklist Dokumen</h2><p class="text-xs text-slate-500">Status checklist ditampilkan sebagai data laporan (read-only).</p></div></div>
        @foreach($details as $claim)
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-2"><div><h3 class="font-bold text-slate-800">{{ $claim->patient_name }} <span class="font-normal text-xs text-slate-500">(RM: {{ $claim->no_rm }})</span></h3><p class="text-xs text-slate-400">Kunjungan {{ $claim->service_date }} • SEP {{ $claim->no_sep ?: '-' }}</p></div><span class="rounded-full px-3 py-1 text-xs font-bold {{ $claim->is_complete ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $claim->checklist_done }}/{{ $claim->checklist_total }} dokumen</span></header>
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                @forelse($claim->checklists as $item)
                <div class="rounded-xl border {{ $item->is_checked ? 'border-slate-200' : 'border-amber-200 bg-amber-50/40' }} p-3">
                    <div class="flex items-center justify-between gap-2"><span class="flex items-center gap-2 text-sm"><span class="flex h-4 w-4 items-center justify-center rounded border {{ $item->is_checked ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-400 bg-white' }}">{{ $item->is_checked ? '✓' : '' }}</span>{{ $item->document_name }}</span><span class="text-xs font-semibold {{ $item->is_checked ? 'text-emerald-700' : 'text-amber-700' }}">{{ $item->is_checked ? 'Lengkap' : 'Belum' }}</span></div>
                    @if(!$item->is_checked && $item->missing_reason)<p class="mt-2 rounded-lg border border-slate-200 bg-white p-2 text-xs text-slate-600">{{ $item->missing_reason }}</p>@endif
                </div>
                @empty <p class="text-sm text-slate-400">Checklist belum tersedia.</p> @endforelse
            </div>
        </article>
        @endforeach
        @if($details->isEmpty())<div class="rounded-2xl border bg-white p-8 text-center text-slate-400">Tidak ada data kunjungan pada filter ini.</div>@endif
    </section>
</div>
@endsection
