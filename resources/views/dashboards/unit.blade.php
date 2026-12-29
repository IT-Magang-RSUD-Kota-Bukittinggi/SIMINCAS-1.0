@extends('layouts.app')

@section('title', 'Dashboard Unit — SIMINCAS')
@section('page-title', 'Dashboard Unit')

@section('content')
  @php
    $user = auth()->user();
    $claims = isset($unitClaims) ? collect($unitClaims) : collect();
  @endphp

  <div class="space-y-6">
    <section class="rounded-2xl bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-simincas-mist text-simincas-forest">
          Unit Pelayanan
        </span>
        <h2 class="text-2xl font-extrabold tracking-tight mt-2">
          Dashboard Unit — {{ $user->name ?? 'Admin Unit' }}
        </h2>
        <p class="text-sm text-simincas-mist mt-1">
          Monitoring kelengkapan dan penyerahan berkas klaim RSUD Kota Bukittinggi
        </p>
      </div>

      @if (($user->role ?? '') === 'super_admin' && \Illuminate\Support\Facades\Route::has('super-admin.dashboard'))
        <a
          href="{{ route('super-admin.dashboard') }}"
          class="self-start sm:self-center px-4 py-2.5 rounded-xl bg-white text-simincas-forest text-xs font-bold hover:bg-simincas-mist transition shrink-0"
        >
          Kembali ke Super Admin
        </a>
      @endif
    </section>

    @include('dashboards.partials.stats-unit')

    <section class="bg-white rounded-2xl border border-simincas-mist shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-simincas-mist flex items-center justify-between">
        <div>
          <h3 class="text-sm font-bold text-simincas-forest">Daftar Berkas Kunjungan Unit</h3>
          <p class="text-xs text-slate-500">Menampilkan {{ $claims->count() }} data kunjungan terbaru.</p>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[720px] text-sm">
          <thead>
            <tr class="bg-simincas-mist/40 border-b border-simincas-mist text-xs uppercase text-simincas-forest">
              <th class="py-3 px-4">Pasien &amp; No. RM</th>
              <th class="py-3 px-4">No. SEP</th>
              <th class="py-3 px-4">Tanggal Layanan</th>
              <th class="py-3 px-4">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse ($claims as $claim)
              <tr class="hover:bg-simincas-mist/20">
                <td class="py-3 px-4">
                  <div class="font-semibold text-slate-900">{{ $claim->patient_name ?? '-' }}</div>
                  <div class="text-xs font-mono text-slate-400">RM: {{ $claim->no_rm ?? '-' }}</div>
                </td>
                <td class="py-3 px-4 font-mono text-xs">{{ $claim->no_sep ?: '(Belum Ada SEP)' }}</td>
                <td class="py-3 px-4 text-xs">{{ $claim->service_date ?? '-' }}</td>
                <td class="py-3 px-4">
                  <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-simincas-mist text-simincas-forest">
                    {{ $claim->status ?? 'Belum Lengkap' }}
                  </span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="py-8 text-center text-xs text-slate-400">
                  Belum ada data berkas kunjungan untuk unit ini.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
