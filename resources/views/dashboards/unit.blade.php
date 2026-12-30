@extends('layouts.app')

@section('title', 'Dashboard Unit — SIMINCAS')
@section('page-title', 'Dashboard Unit')

@section('content')
  @php
    $user = auth()->user();
    $unitName = $user?->unit?->unit_name ?? ($user?->full_name ?? 'Admin Unit');
    $claims = isset($unitClaims) ? collect($unitClaims) : collect();
    $feedbackList = isset($feedbacks) ? collect($feedbacks) : collect();
    $revisionCount = $feedbackList->where('status_key', 'perlu_revisi')->count();
  @endphp

  <div class="space-y-6">
    <section class="rounded-2xl bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-simincas-mist text-simincas-forest">
          Unit Pelayanan
        </span>
        <h2 class="text-2xl font-extrabold tracking-tight mt-2">
          Dashboard — {{ $unitName }}
        </h2>
        <p class="text-sm text-simincas-mist mt-1">
          Monitoring kelengkapan dan penyerahan berkas klaim RSUD Kota Bukittinggi
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 self-start sm:self-center shrink-0">
        @if (\Illuminate\Support\Facades\Route::has('unit.berkas.index'))
          <a
            href="{{ route('unit.berkas.index') }}"
            class="px-4 py-2.5 rounded-xl bg-white text-simincas-forest text-xs font-bold hover:bg-simincas-mist transition shadow-sm"
          >
            Kelola Berkas Unit
          </a>
        @endif

        @if (($user->role_name ?? '') === 'super_admin' && \Illuminate\Support\Facades\Route::has('super-admin.dashboard'))
          <a
            href="{{ route('super-admin.dashboard') }}"
            class="px-4 py-2.5 rounded-xl bg-black/20 text-white text-xs font-bold hover:bg-black/30 transition"
          >
            Kembali ke Super Admin
          </a>
        @endif
      </div>
    </section>

    @include('dashboards.partials.stats-unit')

    {{-- Pemberitahuan & Umpan Balik Casemix --}}
    <section class="bg-white rounded-2xl border {{ $revisionCount > 0 ? 'border-rose-200' : 'border-simincas-mist' }} shadow-sm overflow-hidden">
      <div class="px-5 py-4 {{ $revisionCount > 0 ? 'bg-rose-50/80 border-b border-rose-200/70' : 'bg-simincas-mist/30 border-b border-simincas-mist' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <span class="w-9 h-9 rounded-xl {{ $revisionCount > 0 ? 'bg-rose-100 text-rose-600' : 'bg-simincas-mist text-simincas-forest' }} flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
            </svg>
          </span>
          <div>
            <h3 class="text-sm font-bold {{ $revisionCount > 0 ? 'text-rose-950' : 'text-simincas-forest' }}">
              Pemberitahuan &amp; Umpan Balik Casemix
            </h3>
            <p class="text-xs {{ $revisionCount > 0 ? 'text-rose-700' : 'text-slate-500' }}">
              Daftar berkas yang dikembalikan (Perlu Revisi) atau perlu segera dilengkapi.
            </p>
          </div>
        </div>

        <span class="self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold {{ $revisionCount > 0 ? 'bg-rose-200 text-rose-900' : 'bg-simincas-mist text-simincas-forest' }}">
          {{ $feedbackList->count() }} Perlu Tindak Lanjut
        </span>
      </div>

      <div class="divide-y divide-slate-100">
        @forelse ($feedbackList as $fb)
          @php
            $isRev = ($fb['status_key'] ?? '') === 'perlu_revisi';
          @endphp
          <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
            <div>
              <p class="text-sm font-semibold text-slate-900">
                {{ $fb['nama'] ?? '-' }}
                <span class="text-xs font-mono font-normal text-slate-500">&bull; RM {{ $fb['rm'] ?? '-' }}</span>
                <span class="ml-1.5 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isRev ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                  {{ $fb['status'] ?? '-' }}
                </span>
              </p>
              <p class="text-xs {{ $isRev ? 'text-rose-700 font-medium' : 'text-slate-600' }} mt-1">
                {{ $fb['pesan'] ?? '-' }}
              </p>
              <p class="text-[11px] text-slate-400 mt-1">
                Tanggal kunjungan: {{ $fb['tanggal'] ?? '-' }}
              </p>
            </div>
            <a href="{{ $fb['url'] ?? '#' }}"
              class="self-start sm:self-center px-3.5 py-2 rounded-xl {{ $isRev ? 'bg-rose-600 hover:bg-rose-700' : 'bg-simincas-forest hover:bg-[#37633D]' }} text-white text-xs font-semibold transition shrink-0">
              {{ $isRev ? 'Buka & Perbaiki' : 'Lengkapi Berkas' }}
            </a>
          </div>
        @empty
          <div class="p-6 text-center text-xs font-semibold text-simincas-forest bg-simincas-mist/25">
            Tidak ada umpan balik revisi dari Casemix. Semua berkas unit terkendali.
          </div>
        @endforelse
      </div>
    </section>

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
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse ($claims as $claim)
              @php
                $stKey = $claim->status_key ?? 'belum_lengkap';
                $badgeCls = match ($stKey) {
                    'terverifikasi' => 'bg-emerald-100 text-emerald-800',
                    'terkumpul' => 'bg-sky-100 text-sky-800',
                    'perlu_revisi' => 'bg-rose-100 text-rose-800',
                    'menunggu_sep' => 'bg-red-100 text-red-800',
                    default => 'bg-amber-100 text-amber-800',
                };
              @endphp
              <tr class="hover:bg-simincas-mist/20">
                <td class="py-3 px-4">
                  <div class="font-semibold text-slate-900">{{ $claim->patient_name ?? '-' }}</div>
                  <div class="text-xs font-mono text-slate-400">RM: {{ $claim->no_rm ?? '-' }}</div>
                </td>
                <td class="py-3 px-4 font-mono text-xs">{{ $claim->no_sep ?: '(Belum Ada SEP)' }}</td>
                <td class="py-3 px-4 text-xs">{{ $claim->service_date ? substr((string) $claim->service_date, 0, 10) : '-' }}</td>
                <td class="py-3 px-4">
                  <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeCls }}">
                    {{ $claim->status_label ?? ($claim->status ?? 'Belum Lengkap') }}
                  </span>
                </td>
                <td class="py-3 px-4 text-right">
                  @if (\Illuminate\Support\Facades\Route::has('unit.berkas.index'))
                    <a href="{{ route('unit.berkas.index', ['claim' => $claim->claim_files_id]) }}"
                      class="inline-flex px-3 py-1.5 rounded-lg text-xs font-bold bg-simincas-mist text-simincas-forest hover:bg-simincas-sprout/60 transition">
                      Buka
                    </a>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="py-8 text-center text-xs text-slate-400">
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
