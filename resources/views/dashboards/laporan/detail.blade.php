@extends('layouts.app')
@section('title', 'Rincian Laporan Kunjungan — SIMINCAS')
@section('content')
<div class="space-y-4">
    <a href="{{ url()->previous() }}" class="text-sm font-semibold text-emerald-700">← Kembali ke laporan</a>
    <div class="rounded-2xl border bg-white p-5">
        <h1 class="text-xl font-bold">Rincian Pengumpulan Berkas</h1>
        <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div><span class="text-slate-500">Pasien</span><p class="font-semibold">{{ $claim->patient_name }}</p></div>
            <div><span class="text-slate-500">No. RM</span><p class="font-semibold">{{ $claim->no_rm }}</p></div>
            <div><span class="text-slate-500">Unit</span><p class="font-semibold">{{ $claim->unit_name }}</p></div>
            <div><span class="text-slate-500">No. SEP</span><p class="font-semibold">{{ $claim->no_sep ?: '-' }}</p></div>
            <div><span class="text-slate-500">Tanggal kunjungan</span><p class="font-semibold">{{ $claim->service_date }}</p></div>
            <div><span class="text-slate-500">Status</span><p class="font-semibold">{{ $claim->status }}</p></div>
        </div>
        <div class="mt-5 rounded-xl bg-slate-50 p-4"><span class="text-sm text-slate-500">Checklist wajib lengkap</span><p class="text-2xl font-bold">{{ $done }}/{{ $total }}</p></div>
    </div>
    <div class="overflow-hidden rounded-2xl border bg-white">
        <h2 class="border-b p-4 font-bold">Daftar Checklist Berkas</h2>
        <table class="w-full text-sm"><thead class="bg-slate-50 text-left text-xs text-slate-500"><tr><th class="p-3">Nama dokumen</th><th class="p-3">Wajib</th><th class="p-3">Kelengkapan</th><th class="p-3">Catatan</th></tr></thead><tbody class="divide-y">
        @forelse($checklists as $item)
        <tr><td class="p-3">{{ $item->document_name }}</td><td class="p-3">{{ $item->is_mandatory ? 'Ya' : 'Tidak / custom' }}</td><td class="p-3">{{ $item->is_checked ? 'Lengkap' : 'Belum lengkap' }}</td><td class="p-3">{{ $item->missing_reason ?: '-' }}</td></tr>
        @empty
        <tr><td colspan="4" class="p-6 text-center text-slate-500">Checklist belum tersedia untuk kunjungan ini.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>
@endsection
