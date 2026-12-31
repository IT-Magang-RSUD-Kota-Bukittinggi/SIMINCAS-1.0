@extends('layouts.app')

@section('title', 'Audit Log — SIMINCAS')
@section('page-title', 'Audit Log')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-simincas-forest">ADMINISTRASI</p>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Audit Log</h1>
        <p class="text-sm text-slate-500 mt-1">
            Jejak aktivitas bisnis append-only. Hanya baca; tidak dapat diubah atau dihapus dari aplikasi.
        </p>
    </div>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Dari</label>
                <input type="date" name="dari" value="{{ request('dari') }}"
                    class="w-full rounded-xl border-simincas-mist text-sm focus:border-simincas-leaf focus:ring-simincas-leaf">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Sampai</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}"
                    class="w-full rounded-xl border-simincas-mist text-sm focus:border-simincas-leaf focus:ring-simincas-leaf">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Aksi</label>
                <select name="aksi"
                    class="w-full rounded-xl border-simincas-mist text-sm focus:border-simincas-leaf focus:ring-simincas-leaf">
                    <option value="Semua aksi">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(request('aksi') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">User ID</label>
                <input type="text" name="user_id" value="{{ request('user_id') }}" placeholder="Opsional"
                    class="w-full rounded-xl border-simincas-mist text-sm focus:border-simincas-leaf focus:ring-simincas-leaf">
            </div>
            <div class="flex items-end">
                <a href="{{ route('super-admin.audit-log') }}"
                    class="w-full text-center px-4 py-2.5 rounded-xl border border-simincas-mist text-sm font-semibold text-slate-700 hover:bg-simincas-mist/40 transition">
                    Reset Filter
                </a>
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-simincas-mist shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Waktu</th>
                        <th class="px-5 py-3 text-left font-semibold">Aksi</th>
                        <th class="px-5 py-3 text-left font-semibold">Pelaku</th>
                        <th class="px-5 py-3 text-left font-semibold">Kunjungan</th>
                        <th class="px-5 py-3 text-left font-semibold">Unit</th>
                        <th class="px-5 py-3 text-right font-semibold">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $actionColors = [
                                'SUBMIT'     => 'bg-emerald-100 text-emerald-800',
                                'SAVE_DRAFT' => 'bg-sky-100 text-sky-800',
                                'RECEIPT'    => 'bg-violet-100 text-violet-800',
                                'VERIFY'     => 'bg-amber-100 text-amber-800',
                            ];
                            $badge = $actionColors[$log->action] ?? 'bg-slate-100 text-slate-700';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 whitespace-nowrap text-slate-700">
                                {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $badge }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">
                                    {{ $log->user?->full_name ?? '—' }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $log->user?->username ?? '—' }} • {{ strtoupper(str_replace('_', ' ', $log->user?->role_name ?? '')) }}
                                </div>
                            </td>
                            <td class="px-5 py-4 font-mono text-slate-700">
                                {{ $log->claimFile?->visit_id ?? '—' }}
                            </td>
                            <td class="px-5 py-4 text-slate-700">
                                {{ $log->claimFile?->unit?->unit_name ?? $log->user?->unit?->unit_name ?? '—' }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <button type="button"
                                    @click="$dispatch('open-detail', { log: {{ json_encode([
                                        'action' => $log->action,
                                        'old' => $log->old_value,
                                        'new' => $log->new_value,
                                        'user' => $log->user?->full_name,
                                        'time' => $log->created_at?->format('d M Y H:i'),
                                    ]) }} })"
                                    class="px-3.5 py-1.5 rounded-xl border border-simincas-mist text-xs font-semibold text-simincas-forest hover:bg-simincas-mist/50 transition">
                                    Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">
                                Belum ada data audit log.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Detail (Alpine) --}}
<div x-data="{ open: false, detail: {} }"
     @open-detail.window="detail = $event.detail.log; open = true"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
     @keydown.escape.window="open = false">
    <div @click.outside="open = false" class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900">Detail Audit</h3>
            <button @click="open = false" class="text-slate-400 hover:text-slate-600">✕</button>
        </div>
        <div class="space-y-3 text-sm">
            <div><span class="font-semibold text-slate-600">Waktu:</span> <span x-text="detail.time"></span></div>
            <div><span class="font-semibold text-slate-600">Aksi:</span> <span x-text="detail.action"></span></div>
            <div><span class="font-semibold text-slate-600">Pelaku:</span> <span x-text="detail.user"></span></div>
            <div>
                <div class="font-semibold text-slate-600 mb-1">Old Value</div>
                <pre class="bg-slate-50 p-3 rounded-xl text-xs overflow-auto max-h-40" x-text="detail.old || '—'"></pre>
            </div>
            <div>
                <div class="font-semibold text-slate-600 mb-1">New Value</div>
                <pre class="bg-slate-50 p-3 rounded-xl text-xs overflow-auto max-h-40" x-text="detail.new || '—'"></pre>
            </div>
        </div>
    </div>
</div>
@endsection