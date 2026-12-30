@extends('layouts.app')

@section('title', 'Pengumpulan Berkas — ' . $unitDisplayName . ' | SIMINCAS')
@section('page-title', 'Pengumpulan Berkas — ' . $unitDisplayName)

@section('content')
<style>
  .ub-modal-backdrop {
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.22s ease;
  }
  .ub-modal-backdrop.active {
    opacity: 1;
    pointer-events: auto;
  }
  .ub-modal-panel {
    opacity: 0;
    transform: scale(0.95) translateY(10px);
    transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
  }
  .ub-modal-backdrop.active .ub-modal-panel {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
  .ub-toast-item {
    animation: ubSlideInRight 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
  }
  @keyframes ubSlideInRight {
    from { opacity: 0; transform: translateX(32px); }
    to { opacity: 1; transform: translateX(0); }
  }
</style>

<div class="space-y-6">
  {{-- Header Halaman --}}
  <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
    <div>
      <p class="text-xs font-semibold text-teal-700 mb-1 tracking-wide">MONITORING PENGUMPULAN</p>
      <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengumpulan Berkas</h2>
      <p class="text-sm text-slate-500 mt-1">
        Kalender kunjungan dan pemeriksaan berkas pasien {{ $unitDisplayName }}.
      </p>
    </div>
    <span class="self-start lg:self-auto px-4 py-2 rounded-xl bg-teal-700 text-white text-xs font-bold shadow-sm">
      {{ $unitDisplayName }}
    </span>
  </div>

  {{-- Kalender Kunjungan & Daftar Kunjungan --}}
  <div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
    <section class="xl:col-span-3 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
          <h3 class="font-bold text-slate-900">Kalender Kunjungan</h3>
          <p class="text-xs text-slate-500 mt-1">Pilih tanggal untuk menampilkan kunjungan {{ $unitDisplayName }}.</p>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" onclick="ubChangeCalendarMonth(-1)"
            class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold transition"
            aria-label="Bulan sebelumnya">‹</button>
          <div class="flex gap-2">
            <select id="ubCalendarMonth" onchange="ubChangeCalendarSelection()"
              class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"></select>
            <select id="ubCalendarYear" onchange="ubChangeCalendarSelection()"
              class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"></select>
          </div>
          <button type="button" onclick="ubChangeCalendarMonth(1)"
            class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold transition"
            aria-label="Bulan berikutnya">›</button>
        </div>
      </div>

      <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold uppercase text-slate-400 mb-2">
        <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
      </div>
      <div id="ubCalendarGrid" class="grid grid-cols-7 gap-1.5"></div>

      <div class="flex flex-wrap items-center gap-4 mt-4 text-[11px] text-slate-500">
        <span class="inline-flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Ada kunjungan / berkas lengkap
        </span>
        <span class="inline-flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span> Perlu tindak lanjut
        </span>
        <span class="inline-flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-full ring-2 ring-teal-700 bg-white"></span> Tanggal dipilih
        </span>
      </div>
    </section>

    <section class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col">
      <div class="flex items-center justify-between mb-3 gap-2">
        <div>
          <h3 class="font-bold text-slate-900">Daftar Kunjungan</h3>
          <p id="ubVisitDateLabel" class="text-xs text-slate-500 mt-1">Semua tanggal</p>
        </div>
        <span id="ubVisitCount" class="px-2.5 py-1 rounded-lg bg-teal-50 text-teal-700 text-xs font-bold border border-teal-100">
          0 kunjungan
        </span>
      </div>
      <div id="ubVisitList" class="space-y-2 max-h-[290px] overflow-y-auto pr-1 flex-1"></div>
    </section>
  </div>

  {{-- Tabel Pemeriksaan Berkas --}}
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-200">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <div>
          <div class="flex items-center flex-wrap gap-2">
            <h3 class="text-base font-bold text-slate-900">
              Pemeriksaan Berkas — {{ $unitDisplayName }} ({{ $unitCategoryLabel }})
            </h3>
            <span id="ubTableCount"
              class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200 text-[11px] font-bold">
              0 Kunjungan
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            Status otomatis mengikuti SEP, checklist, pengumpulan, dan verifikasi.
          </p>
        </div>
        <button type="button" onclick="ubResetFilters()"
          class="self-start sm:self-auto px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
          Reset Filter
        </button>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <label class="text-xs font-semibold text-slate-600">
          Tanggal kunjungan
          <input id="ubFilterDate" type="date" onchange="ubRenderCalendar(); ubRenderTable()"
            class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500" />
        </label>
        <label class="text-xs font-semibold text-slate-600">
          Status berkas
          <select id="ubFilterStatus" onchange="ubRenderTable()"
            class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
            <option value="Semua">Semua Status</option>
            <option value="Menunggu SEP">Menunggu SEP</option>
            <option value="Belum Lengkap">Belum Lengkap</option>
            <option value="Perlu Revisi">Perlu Revisi</option>
            <option value="Siap Kumpul">Siap Kumpul</option>
            <option value="Terkumpul">Terkumpul</option>
            <option value="Terverifikasi">Terverifikasi</option>
          </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
          Unit pelayanan
          <select disabled
            class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 text-xs">
            <option>{{ $unitDisplayName }}</option>
          </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
          Pencarian
          <input id="ubSearchInput" type="search" oninput="ubRenderTable()"
            placeholder="Nama, No. RM, SEP..."
            class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500" />
        </label>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse min-w-[900px]">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-5">Unit</th>
            <th class="py-3.5 px-5">Pasien &amp; No. RM</th>
            <th class="py-3.5 px-5">No. SEP</th>
            <th class="py-3.5 px-5">Tanggal</th>
            <th class="py-3.5 px-5">Checklist</th>
            <th class="py-3.5 px-5">Status</th>
            <th class="py-3.5 px-5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="ubTableBody" class="divide-y divide-slate-100 text-sm"></tbody>
      </table>
    </div>
  </section>
</div>

{{-- MODAL 1: DETAIL BERKAS & CHECKLIST LIVE --}}
<template x-teleport="body">
<div id="ubClaimModal"
  class="ub-modal-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]"
  onclick="if(event.target.id==='ubClaimModal') ubCloseClaimModal()">
  <div class="ub-modal-panel bg-white w-full max-w-2xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden"
    role="dialog" aria-modal="true">
    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
      <div class="min-w-0">
        <h3 class="text-base font-bold text-slate-900 truncate">
          Detail Berkas &amp; Checklist Live — {{ $unitDisplayName }}
        </h3>
        <p id="ubModalSub" class="text-xs text-slate-500 mt-0.5 truncate"></p>
      </div>
      <div class="flex items-center gap-3 shrink-0">
        <span id="ubLiveSaveBadge"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
          <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Live OK
        </span>
        <button type="button" onclick="ubCloseClaimModal()"
          class="p-1.5 rounded-xl text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition"
          aria-label="Tutup modal">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </div>

    <div class="p-6 space-y-5 max-h-[72vh] overflow-y-auto">
      {{-- Banner Umpan Balik Casemix --}}
      <div id="ubModalFeedbackBanner" class="hidden p-4 rounded-2xl bg-rose-50 border border-rose-200">
        <div class="flex items-start gap-2.5">
          <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <div>
            <p class="text-xs font-bold text-rose-900 uppercase tracking-wide">
              Umpan Balik Admin Casemix (Perlu Revisi)
            </p>
            <p id="ubModalFeedbackText" class="text-sm text-rose-800 mt-1"></p>
          </div>
        </div>
      </div>

      {{-- Input Nomor SEP --}}
      <div class="space-y-2">
        <label for="ubModalSepInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wide">
          Nomor SEP <span class="text-rose-600">*Wajib sebelum dikumpulkan</span>
        </label>
        <input id="ubModalSepInput" type="text" oninput="ubHandleSepInput()"
          placeholder="Contoh: 0301R00112260109"
          class="w-full px-4 py-2.5 text-sm font-mono bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white disabled:bg-slate-100 disabled:text-slate-500" />
        <div id="ubModalSepWarning"
          class="hidden p-3 rounded-xl bg-red-50 border border-red-200 flex items-center gap-2 text-xs text-red-700 font-semibold">
          <svg class="w-4 h-4 shrink-0 text-red-600" fill="none" stroke="currentColor" stroke-width="2"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
          </svg>
          <span>Nomor SEP wajib diisi terlebih dahulu. Tombol "Kumpulkan ke Casemix" terkunci.</span>
        </div>
      </div>

      {{-- Checklist Dokumen --}}
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold text-slate-700 uppercase tracking-wide">
            Checklist Dokumen {{ $unitDisplayName }}
          </span>
          <span id="ubModalChecklistCount" class="text-xs font-bold text-teal-700">0/0 Lengkap</span>
        </div>

        <div id="ubAddDocBox"
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-dashed border-teal-300 bg-teal-50/60 p-3">
          <div>
            <p class="text-xs font-semibold text-slate-800">Tambah dokumen untuk pasien ini</p>
            <p class="text-[11px] text-slate-500 mt-0.5">
              Pilih dari master data berkas {{ $unitCategoryLabel }} yang tersedia.
            </p>
          </div>
          <button type="button" onclick="ubOpenDocPickerModal()"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold shrink-0 transition">
            <span>+ Tambah Berkas</span>
          </button>
        </div>

        <div class="flex justify-end">
          <button type="button" id="ubBtnCheckAll" onclick="ubCheckAllDocs()"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-semibold transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Check All</span>
          </button>
        </div>

        <div id="ubModalChecklistList" class="space-y-3"></div>
        <div id="ubModalReasonNotice" class="hidden p-3 rounded-xl text-xs font-semibold flex items-start gap-2"></div>
      </div>
    </div>

    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
      <button type="button" onclick="ubCloseClaimModal()"
        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
        Tutup (Tersimpan Live)
      </button>
      <button type="button" id="ubBtnSubmitCasemix" onclick="ubSubmitClaim()"
        class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-white bg-teal-700 hover:bg-teal-800 disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed inline-flex items-center gap-2 shadow-sm transition">
        <span>Kumpulkan ke Casemix</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
        </svg>
      </button>
    </div>
  </div>
</div>
</template>

{{-- MODAL 2: PILIH DOKUMEN TAMBAHAN --}}
<template x-teleport="body">
<div id="ubDocPickerModal"
  class="ub-modal-backdrop fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]"
  onclick="if(event.target.id==='ubDocPickerModal') ubCloseDocPickerModal()">
  <div class="ub-modal-panel bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
    role="dialog" aria-modal="true">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
      <div>
        <h4 class="text-sm font-bold text-slate-900">Tambah Dokumen Pendukung</h4>
        <p class="text-[11px] text-slate-500 mt-0.5">Pilih dokumen dari master checklist unit.</p>
      </div>
      <button type="button" onclick="ubCloseDocPickerModal()"
        class="p-1 rounded-lg text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>
    <div class="p-4 space-y-3">
      <input id="ubDocPickerSearch" type="search" oninput="ubRenderDocPicker()"
        placeholder="Cari nama berkas..."
        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-teal-500" />
      <div id="ubDocPickerList" class="max-h-64 overflow-y-auto space-y-2 pr-1"></div>
    </div>
    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="ubCloseDocPickerModal()"
        class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100">
        Batal
      </button>
      <button type="button" onclick="ubSaveSelectedDocs()"
        class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">
        Tambahkan Terpilih
      </button>
    </div>
  </div>
</div>
</template>

{{-- MODAL 3: KONFIRMASI HAPUS BERKAS TAMBAHAN --}}
<template x-teleport="body">
<div id="ubDeleteDocModal"
  class="ub-modal-backdrop fixed inset-0 z-[65] flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-[2px]"
  onclick="if(event.target.id==='ubDeleteDocModal') ubCloseDeleteDocModal()">
  <div class="ub-modal-panel bg-white w-full max-w-sm rounded-3xl shadow-2xl border border-slate-100 p-6 text-center"
    role="dialog" aria-modal="true" aria-labelledby="ubDeleteDocTitle">
    <div class="w-14 h-14 mx-auto rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4 border border-rose-100">
      <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
      </svg>
    </div>
    <h3 id="ubDeleteDocTitle" class="text-lg font-bold text-slate-900">Hapus Berkas Tambahan?</h3>
    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
      Dokumen <span id="ubDeleteDocName" class="font-semibold text-slate-800"></span> akan dihapus dari checklist pasien ini.
    </p>
    <div class="mt-6 flex items-center gap-3">
      <button type="button" onclick="ubCloseDeleteDocModal()"
        class="flex-1 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-semibold text-sm transition">
        Batal
      </button>
      <button type="button" id="ubBtnConfirmDeleteDoc" onclick="ubConfirmRemoveDoc()"
        class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:bg-rose-300 text-white font-semibold text-sm shadow-sm transition">
        Ya, Hapus
      </button>
    </div>
  </div>
</div>
</template>

{{-- TOAST CONTAINER --}}
<div id="ubToastContainer"
  class="fixed bottom-5 right-5 z-[70] flex flex-col gap-2.5 max-w-xs w-full pointer-events-none"></div>

<script>
  const UB_CONFIG = {
    csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
    unitName: @json($unitDisplayName),
    routes: {
      sep: @json(url('/unit/berkas')) + '/__ID__/sep',
      checklist: @json(url('/unit/berkas')) + '/__ID__/checklist',
      checkAll: @json(url('/unit/berkas')) + '/__ID__/check-all',
      documents: @json(url('/unit/berkas')) + '/__ID__/documents',
      removeDocument: @json(url('/unit/berkas')) + '/__ID__/documents/__ITEM_ID__',
      submit: @json(url('/unit/berkas')) + '/__ID__/submit',
    },
    quickChips: ['Kurang TTD DPJP', 'Menunggu Hasil Lab', 'SEP Belum Valid', 'Billing Belum Final'],
    incompleteStatuses: ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'],
    monthNames: [
      'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ],
  };

  let ubClaims = @json($claimsData);
  const ubMasterDocs = @json($masterDocsData);

  let ubActiveClaimId = null;
  let ubSelectedDocIds = new Set();
  let ubSepTimer = null;
  const ubReasonTimers = {};

  // Default kalender ke bulan dari kunjungan terbaru (atau bulan sekarang)
  const ubInitialDate = (() => {
    const first = ubClaims.find(c => c.tanggal && /^\d{4}-\d{2}-\d{2}$/.test(c.tanggal));
    if (first) {
      const [y, m] = first.tanggal.split('-').map(Number);
      return { year: y, month: m - 1 };
    }
    const now = new Date();
    return { year: now.getFullYear(), month: now.getMonth() };
  })();
  let ubCalendarYear = ubInitialDate.year;
  let ubCalendarMonth = ubInitialDate.month;

  function ubEsc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function ubTodayStr() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  }

  function ubStatusBadge(status) {
    const map = {
      'Menunggu SEP': 'bg-red-50 text-red-700 border-red-200',
      'Belum Lengkap': 'bg-amber-50 text-amber-800 border-amber-200',
      'Perlu Revisi': 'bg-rose-50 text-rose-700 border-rose-200',
      'Siap Kumpul': 'bg-sky-50 text-sky-700 border-sky-200',
      'Terkumpul': 'bg-blue-50 text-blue-700 border-blue-200',
      'Terverifikasi': 'bg-emerald-50 text-emerald-700 border-emerald-200',
    };
    const cls = map[status] || 'bg-slate-100 text-slate-600 border-slate-200';
    return `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border ${cls}">${ubEsc(status)}</span>`;
  }

  function ubToast(message, type = 'success') {
    const container = document.getElementById('ubToastContainer');
    const borderCls = type === 'danger'
      ? 'border-rose-200 text-rose-800'
      : type === 'info'
        ? 'border-teal-200 text-slate-800'
        : 'border-emerald-200 text-slate-800';
    const dotCls = type === 'danger'
      ? 'bg-rose-500'
      : type === 'info'
        ? 'bg-teal-500'
        : 'bg-emerald-500';
    const el = document.createElement('div');
    el.className = `ub-toast-item pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-white border shadow-lg ${borderCls}`;
    el.innerHTML = `<span class="w-2.5 h-2.5 rounded-full ${dotCls} shrink-0"></span><p class="text-xs font-semibold leading-snug">${ubEsc(message)}</p>`;
    container.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateX(20px)';
      el.style.transition = 'all 0.25s ease';
      setTimeout(() => el.remove(), 250);
    }, 3000);
  }

  function ubSetLiveBadge(state) {
    const badge = document.getElementById('ubLiveSaveBadge');
    if (!badge) return;
    if (state === 'saving') {
      badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
      badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> Menyimpan...';
    } else if (state === 'error') {
      badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200';
      badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-500"></span> Gagal';
    } else {
      badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
      badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> Live OK';
    }
  }

  async function ubRequest(url, method, payload = null) {
    const opts = {
      method,
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': UB_CONFIG.csrf,
      },
    };
    if (payload !== null) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(payload);
    }
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.message || 'Terjadi kesalahan saat menyimpan data.');
    }
    return data;
  }

  function ubReplaceClaim(updated) {
    const idx = ubClaims.findIndex(c => c.id === updated.id);
    if (idx !== -1) {
      ubClaims[idx] = updated;
    } else {
      ubClaims.unshift(updated);
    }
    return updated;
  }

  function ubGetCheckedCount(claim) {
    return (claim.docs || []).filter(d => d.is_checked).length;
  }

  function ubIsReadOnly(claim) {
    return claim.status === 'Terkumpul' || claim.status === 'Terverifikasi';
  }

  // ==================== KALENDER ====================
  function ubChangeCalendarMonth(delta) {
    const d = new Date(ubCalendarYear, ubCalendarMonth + delta, 1);
    ubCalendarYear = d.getFullYear();
    ubCalendarMonth = d.getMonth();
    ubRenderCalendar();
  }

  function ubChangeCalendarSelection() {
    ubCalendarMonth = Number(document.getElementById('ubCalendarMonth').value);
    ubCalendarYear = Number(document.getElementById('ubCalendarYear').value);
    ubRenderCalendar();
  }

  function ubSelectCalendarDate(dateString) {
    document.getElementById('ubFilterDate').value = dateString;
    ubRenderCalendar();
    ubRenderTable();
  }

  function ubRenderCalendar() {
    const monthSel = document.getElementById('ubCalendarMonth');
    const yearSel = document.getElementById('ubCalendarYear');
    if (!monthSel || !yearSel) return;

    monthSel.innerHTML = UB_CONFIG.monthNames
      .map((m, i) => `<option value="${i}" ${i === ubCalendarMonth ? 'selected' : ''}>${m}</option>`)
      .join('');

    const years = new Set([ubCalendarYear, new Date().getFullYear()]);
    ubClaims.forEach(c => {
      const y = Number((c.tanggal || '').slice(0, 4));
      if (y) years.add(y);
    });
    const minY = Math.min(...years) - 1;
    const maxY = Math.max(...years) + 1;
    yearSel.innerHTML = Array.from({ length: maxY - minY + 1 }, (_, i) => minY + i)
      .map(y => `<option value="${y}" ${y === ubCalendarYear ? 'selected' : ''}>${y}</option>`)
      .join('');

    const firstDay = new Date(ubCalendarYear, ubCalendarMonth, 1).getDay();
    const daysInMonth = new Date(ubCalendarYear, ubCalendarMonth + 1, 0).getDate();
    const selectedDate = document.getElementById('ubFilterDate').value;
    const today = ubTodayStr();

    let cells = '';
    for (let i = 0; i < firstDay; i++) {
      cells += '<div class="min-h-10 rounded-lg"></div>';
    }

    for (let day = 1; day <= daysInMonth; day++) {
      const dateStr = `${ubCalendarYear}-${String(ubCalendarMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
      const visits = ubClaims.filter(c => c.tanggal === dateStr);
      const incomplete = visits.filter(c => UB_CONFIG.incompleteStatuses.includes(c.status)).length;
      const isSelected = selectedDate === dateStr;
      const isToday = today === dateStr;

      const color = incomplete > 0
        ? 'bg-rose-600 hover:bg-rose-700 text-white border-rose-600'
        : visits.length
          ? 'bg-emerald-100 hover:bg-emerald-200 text-emerald-800 border-emerald-200'
          : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border-slate-100';

      const title = incomplete > 0
        ? `${incomplete} pasien masih memiliki berkas belum selesai`
        : visits.length
          ? `${visits.length} kunjungan, seluruh berkas lengkap`
          : 'Tidak ada kunjungan';

      cells += `<button type="button" onclick="ubSelectCalendarDate('${dateStr}')"
        title="${ubEsc(title)}"
        class="group relative min-h-10 rounded-lg border ${color} ${isSelected ? 'ring-2 ring-teal-700 ring-offset-1' : ''} ${isToday ? 'font-extrabold' : ''} text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-teal-600">
        <span>${day}</span>
        ${incomplete > 0 ? `<span class="absolute -top-1 -right-1 min-w-[17px] h-[17px] px-1 rounded-full bg-white text-rose-700 border border-rose-200 text-[9px] leading-[15px] font-extrabold">${incomplete}</span>` : ''}
      </button>`;
    }

    document.getElementById('ubCalendarGrid').innerHTML = cells;
    ubRenderVisitList();
  }

  function ubRenderVisitList() {
    const date = document.getElementById('ubFilterDate')?.value || '';
    const visits = ubClaims
      .filter(c => !date || c.tanggal === date)
      .sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));

    const label = document.getElementById('ubVisitDateLabel');
    const count = document.getElementById('ubVisitCount');
    const list = document.getElementById('ubVisitList');

    label.textContent = date
      ? new Date(date + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
      : 'Semua tanggal';
    count.textContent = `${visits.length} kunjungan`;

    if (!visits.length) {
      list.innerHTML = `<div class="py-10 text-center text-xs text-slate-400">Tidak ada kunjungan ${ubEsc(UB_CONFIG.unitName)} pada tanggal ini.</div>`;
      return;
    }

    list.innerHTML = visits.map(c => {
      const tone = (c.status === 'Menunggu SEP' || c.status === 'Perlu Revisi')
        ? 'bg-rose-50 text-rose-700 border-rose-200'
        : c.status === 'Belum Lengkap'
          ? 'bg-amber-50 text-amber-800 border-amber-200'
          : 'bg-emerald-50 text-emerald-700 border-emerald-200';
      return `<button type="button" onclick="ubOpenClaimModal(${c.id})"
        class="w-full text-left rounded-xl border border-slate-200 p-3 hover:border-teal-300 hover:bg-teal-50/30 transition">
        <div class="flex items-start justify-between gap-2">
          <span class="text-xs font-bold text-slate-800">${ubEsc(c.nama)}</span>
          <span class="shrink-0 px-2 py-0.5 rounded-full border text-[10px] font-semibold ${tone}">${ubEsc(c.status)}</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1.5">${ubEsc(c.unit)} · RM ${ubEsc(c.no_rm)} · ${ubEsc(c.tanggal)}</p>
      </button>`;
    }).join('');
  }

  // ==================== TABEL ====================
  function ubResetFilters() {
    document.getElementById('ubFilterDate').value = '';
    document.getElementById('ubFilterStatus').value = 'Semua';
    document.getElementById('ubSearchInput').value = '';
    ubRenderCalendar();
    ubRenderTable();
  }

  function ubRenderTable() {
    const dt = document.getElementById('ubFilterDate').value;
    const st = document.getElementById('ubFilterStatus').value;
    const q = document.getElementById('ubSearchInput').value.toLowerCase().trim();

    const filtered = ubClaims.filter(c => {
      if (dt && c.tanggal !== dt) return false;
      if (st !== 'Semua' && c.status !== st) return false;
      if (q) {
        const hay = `${c.nama} ${c.no_rm} ${c.no_sep} ${c.unit}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    document.getElementById('ubTableCount').textContent = `${filtered.length} Kunjungan`;
    ubRenderVisitList();

    const tbody = document.getElementById('ubTableBody');
    if (!filtered.length) {
      tbody.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-xs text-slate-400">Tidak ada berkas ${ubEsc(UB_CONFIG.unitName)} pada tanggal / filter ini.</td></tr>`;
      return;
    }

    tbody.innerHTML = filtered.map(c => {
      const done = ubGetCheckedCount(c);
      const total = (c.docs || []).length;

      let btnLabel = 'Isi Checklist';
      let btnCls = 'bg-teal-50 text-teal-800 hover:bg-teal-100 border-teal-200';
      if (c.status === 'Perlu Revisi') {
        btnLabel = 'Perbaiki (Feedback)';
        btnCls = 'bg-rose-50 text-rose-700 hover:bg-rose-100 border-rose-200';
      } else if (c.status === 'Belum Lengkap') {
        btnLabel = 'Update Laporan';
        btnCls = 'bg-amber-50 text-amber-800 hover:bg-amber-100 border-amber-200';
      } else if (c.status === 'Siap Kumpul') {
        btnLabel = 'Kumpulkan →';
        btnCls = 'bg-teal-700 text-white hover:bg-teal-800 border-teal-700';
      } else if (c.status === 'Terkumpul' || c.status === 'Terverifikasi') {
        btnLabel = 'Lihat Detail';
        btnCls = 'bg-slate-50 text-slate-700 hover:bg-slate-100 border-slate-200';
      }

      return `<tr class="hover:bg-slate-50/80 transition-colors">
        <td class="py-3.5 px-5 text-xs font-bold text-slate-700 whitespace-nowrap">${ubEsc(c.unit)}</td>
        <td class="py-3.5 px-5 whitespace-nowrap">
          <div class="font-semibold text-slate-900">${ubEsc(c.nama)}</div>
          <div class="font-mono text-xs text-slate-400">RM: ${ubEsc(c.no_rm)}</div>
        </td>
        <td class="py-3.5 px-5 font-mono text-xs ${c.no_sep ? 'text-slate-700' : 'text-red-500 italic'} whitespace-nowrap">
          ${c.no_sep ? ubEsc(c.no_sep) : '(Belum Ada SEP)'}
        </td>
        <td class="py-3.5 px-5 text-xs font-medium text-slate-600 whitespace-nowrap">${ubEsc(c.tanggal)}</td>
        <td class="py-3.5 px-5 text-xs font-semibold text-slate-600 whitespace-nowrap">${done}/${total} Item</td>
        <td class="py-3.5 px-5 whitespace-nowrap">${ubStatusBadge(c.status)}</td>
        <td class="py-3.5 px-5 text-right whitespace-nowrap">
          <button type="button" onclick="ubOpenClaimModal(${c.id})"
            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition ${btnCls}">
            ${btnLabel}
          </button>
        </td>
      </tr>`;
    }).join('');
  }

  // ==================== MODAL DETAIL & CHECKLIST LIVE ====================
  function ubOpenClaimModal(id) {
    const c = ubClaims.find(x => x.id === id);
    if (!c) return;
    ubActiveClaimId = id;

    document.getElementById('ubModalSub').textContent = `${c.nama} (RM: ${c.no_rm}) • Tgl: ${c.tanggal}`;
    const sepInput = document.getElementById('ubModalSepInput');
    sepInput.value = c.no_sep || '';
    sepInput.disabled = ubIsReadOnly(c);

    const fbBanner = document.getElementById('ubModalFeedbackBanner');
    if (c.status === 'Perlu Revisi' && c.feedback) {
      fbBanner.classList.remove('hidden');
      document.getElementById('ubModalFeedbackText').textContent = c.feedback;
    } else {
      fbBanner.classList.add('hidden');
    }

    const readOnly = ubIsReadOnly(c);
    document.getElementById('ubAddDocBox').classList.toggle('hidden', readOnly);
    document.getElementById('ubBtnCheckAll').classList.toggle('hidden', readOnly);

    ubRenderModalChecklist(c);
    ubValidateSubmitButton(c);
    ubSetLiveBadge('ok');
    document.getElementById('ubClaimModal').classList.add('active');
  }

  function ubCloseClaimModal() {
    ubCloseDeleteDocModal();
    ubCloseDocPickerModal();
    document.getElementById('ubClaimModal').classList.remove('active');
    ubActiveClaimId = null;
    ubRenderCalendar();
    ubRenderTable();
  }

  function ubValidateSubmitButton(c) {
    const sepVal = (document.getElementById('ubModalSepInput').value || '').trim();
    const warning = document.getElementById('ubModalSepWarning');
    const notice = document.getElementById('ubModalReasonNotice');
    const submitBtn = document.getElementById('ubBtnSubmitCasemix');
    const readOnly = ubIsReadOnly(c);

    const docs = c.docs || [];
    const uncheckedDocs = docs.filter(d => !d.is_checked);
    const missingWithoutReason = uncheckedDocs.filter(d => !(d.missing_reason || '').trim());

    warning.classList.toggle('hidden', sepVal !== '' || readOnly);

    if (notice) {
      if (readOnly || uncheckedDocs.length === 0) {
        notice.classList.add('hidden');
      } else if (missingWithoutReason.length > 0) {
        notice.className = 'p-3 rounded-xl text-xs font-semibold flex items-start gap-2 bg-amber-50 border border-amber-200 text-amber-900';
        notice.textContent = `Masih ada ${missingWithoutReason.length} dokumen belum lengkap yang belum diberi alasan/komentar. Isi komentar/alasan agar berkas tetap dapat dikumpulkan.`;
      } else {
        notice.className = 'p-3 rounded-xl text-xs font-semibold flex items-start gap-2 bg-sky-50 border border-sky-200 text-sky-900';
        notice.textContent = `${uncheckedDocs.length} dokumen belum lengkap sudah memiliki alasan/komentar. Berkas dapat dikumpulkan dengan catatan ke Casemix.`;
      }
    }

    if (readOnly) {
      submitBtn.disabled = true;
      submitBtn.querySelector('span').textContent = c.status === 'Terverifikasi' ? 'Sudah Terverifikasi' : 'Sudah Dikumpulkan';
    } else {
      submitBtn.disabled = sepVal === '' || missingWithoutReason.length > 0;
      submitBtn.querySelector('span').textContent = uncheckedDocs.length > 0
        ? 'Kumpulkan dengan Catatan'
        : 'Kumpulkan ke Casemix';
    }
  }

  function ubHandleSepInput() {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;

    const val = document.getElementById('ubModalSepInput').value.trim();
    c.no_sep = val;
    ubValidateSubmitButton(c);
    ubSetLiveBadge('saving');

    clearTimeout(ubSepTimer);
    ubSepTimer = setTimeout(async () => {
      try {
        const res = await ubRequest(
          UB_CONFIG.routes.sep.replace('__ID__', c.id),
          'PATCH',
          { no_sep: val }
        );
        const updated = ubReplaceClaim(res.claim);
        ubValidateSubmitButton(updated);
        ubSetLiveBadge('ok');
        ubRenderCalendar();
        ubRenderTable();
      } catch (err) {
        ubSetLiveBadge('error');
        ubToast(err.message, 'danger');
      }
    }, 450);
  }

  function ubRenderModalChecklist(c) {
    const docs = c.docs || [];
    const done = docs.filter(d => d.is_checked).length;
    const readOnly = ubIsReadOnly(c);

    document.getElementById('ubModalChecklistCount').textContent = `${done}/${docs.length} Lengkap`;
    const list = document.getElementById('ubModalChecklistList');

    if (!docs.length) {
      list.innerHTML = `<div class="p-6 rounded-xl border border-dashed border-slate-300 text-center text-xs text-slate-400">Belum ada item checklist. Klik "Tambah Berkas" untuk menambahkan.</div>`;
      return;
    }

    list.innerHTML = docs.map((d, idx) => {
      const checked = !!d.is_checked;
      const reason = d.missing_reason || '';
      return `<div class="p-3.5 rounded-2xl border ${checked ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/50'} space-y-2.5 transition">
        <div class="flex items-center justify-between gap-2">
          <label class="flex items-center gap-2.5 ${readOnly ? 'cursor-default' : 'cursor-pointer'} text-sm font-semibold text-slate-800">
            <input type="checkbox" ${checked ? 'checked' : ''} ${readOnly ? 'disabled' : ''}
              onchange="ubToggleDoc(${idx}, this.checked)"
              class="w-4 h-4 rounded accent-teal-700" />
            <span>${ubEsc(d.document_name)}</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${d.is_mandatory ? 'bg-teal-50 text-teal-700 border border-teal-100' : 'bg-blue-50 text-blue-700 border border-blue-100'}">
              ${d.is_mandatory ? 'Wajib' : 'Tambahan'}
            </span>
          </label>
          <div class="flex items-center gap-2 shrink-0">
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full ${checked ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'}">
              ${checked ? 'Lengkap' : 'Belum'}
            </span>
            ${(!d.is_mandatory && !readOnly && d.checklist_item_id) ? `
              <button type="button" onclick="ubRemoveDoc(${idx})" title="Hapus berkas tambahan"
                aria-label="Hapus ${ubEsc(d.document_name)}"
                class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-100 border border-transparent hover:border-rose-200 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
              </button>
            ` : ''}
          </div>
        </div>
        ${!checked ? `
          <div class="space-y-1.5 pt-1 border-t border-amber-200/70">
            <textarea rows="2" ${readOnly ? 'disabled' : ''}
              oninput="ubUpdateDocReason(${idx}, this.value)"
              placeholder="Tuliskan alasan berkas belum lengkap..."
              class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none disabled:bg-slate-100">${ubEsc(reason)}</textarea>
            ${!readOnly ? `
              <div class="flex flex-wrap gap-1.5">
                ${UB_CONFIG.quickChips.map(chip => `
                  <button type="button" onclick="ubApplyChip(${idx}, '${ubEsc(chip)}')"
                    class="px-2 py-0.5 rounded-md bg-white hover:bg-teal-50 hover:text-teal-800 border border-slate-200 text-[10px] font-medium text-slate-600 transition">
                    + ${ubEsc(chip)}
                  </button>
                `).join('')}
              </div>
            ` : ''}
          </div>
        ` : ''}
      </div>`;
    }).join('');
  }

  async function ubSaveChecklistItem(claim, doc, rerenderList = true) {
    ubSetLiveBadge('saving');
    try {
      const res = await ubRequest(
        UB_CONFIG.routes.checklist.replace('__ID__', claim.id),
        'PATCH',
        {
          checklist_item_id: doc.checklist_item_id || null,
          checklist_id: doc.checklist_id || null,
          document_name: doc.document_name,
          is_checked: !!doc.is_checked,
          missing_reason: doc.is_checked ? '' : (doc.missing_reason || ''),
        }
      );
      const updated = ubReplaceClaim(res.claim);
      if (rerenderList) {
        ubRenderModalChecklist(updated);
      }
      ubValidateSubmitButton(updated);
      ubSetLiveBadge('ok');
      ubRenderCalendar();
      ubRenderTable();
    } catch (err) {
      ubSetLiveBadge('error');
      ubToast(err.message, 'danger');
    }
  }

  function ubToggleDoc(idx, isChecked) {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    const doc = c.docs[idx];
    if (!doc) return;
    doc.is_checked = isChecked;
    if (isChecked) doc.missing_reason = '';
    ubRenderModalChecklist(c);
    ubValidateSubmitButton(c);
    ubSaveChecklistItem(c, doc, true);
  }

  function ubUpdateDocReason(idx, val) {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    const doc = c.docs[idx];
    if (!doc) return;
    doc.missing_reason = val;
    ubValidateSubmitButton(c);
    ubSetLiveBadge('saving');

    clearTimeout(ubReasonTimers[idx]);
    ubReasonTimers[idx] = setTimeout(() => {
      ubSaveChecklistItem(c, doc, false);
    }, 500);
  }

  function ubApplyChip(idx, chip) {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    const doc = c.docs[idx];
    if (!doc) return;
    const cur = (doc.missing_reason || '').trim();
    doc.missing_reason = cur ? (cur.includes(chip) ? cur : `${cur}; ${chip}`) : chip;
    ubRenderModalChecklist(c);
    ubValidateSubmitButton(c);
    ubSaveChecklistItem(c, doc, true);
  }

  let ubPendingDeleteIdx = null;

  function ubRemoveDoc(idx) {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    const doc = c.docs[idx];
    if (!doc || doc.is_mandatory || !doc.checklist_item_id) return;

    ubPendingDeleteIdx = idx;
    document.getElementById('ubDeleteDocName').textContent = `"${doc.document_name}"`;
    const btn = document.getElementById('ubBtnConfirmDeleteDoc');
    btn.disabled = false;
    btn.textContent = 'Ya, Hapus';
    document.getElementById('ubDeleteDocModal').classList.add('active');
  }

  function ubCloseDeleteDocModal() {
    document.getElementById('ubDeleteDocModal').classList.remove('active');
    ubPendingDeleteIdx = null;
  }

  async function ubConfirmRemoveDoc() {
    if (ubPendingDeleteIdx === null) return;
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) {
      ubCloseDeleteDocModal();
      return;
    }
    const doc = c.docs[ubPendingDeleteIdx];
    if (!doc || doc.is_mandatory || !doc.checklist_item_id) {
      ubCloseDeleteDocModal();
      return;
    }

    const btn = document.getElementById('ubBtnConfirmDeleteDoc');
    btn.disabled = true;
    btn.textContent = 'Menghapus...';
    ubSetLiveBadge('saving');

    try {
      const url = UB_CONFIG.routes.removeDocument
        .replace('__ID__', c.id)
        .replace('__ITEM_ID__', doc.checklist_item_id);
      const res = await ubRequest(url, 'DELETE');
      const updated = ubReplaceClaim(res.claim);
      ubCloseDeleteDocModal();
      ubRenderModalChecklist(updated);
      ubValidateSubmitButton(updated);
      ubSetLiveBadge('ok');
      ubRenderCalendar();
      ubRenderTable();
      ubToast(res.message || 'Dokumen tambahan berhasil dihapus.', 'success');
    } catch (err) {
      btn.disabled = false;
      btn.textContent = 'Ya, Hapus';
      ubSetLiveBadge('error');
      ubToast(err.message, 'danger');
    }
  }

  async function ubCheckAllDocs() {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    ubSetLiveBadge('saving');
    try {
      const res = await ubRequest(
        UB_CONFIG.routes.checkAll.replace('__ID__', c.id),
        'POST'
      );
      const updated = ubReplaceClaim(res.claim);
      ubRenderModalChecklist(updated);
      ubValidateSubmitButton(updated);
      ubSetLiveBadge('ok');
      ubRenderCalendar();
      ubRenderTable();
      ubToast('Semua dokumen ditandai lengkap.', 'success');
    } catch (err) {
      ubSetLiveBadge('error');
      ubToast(err.message, 'danger');
    }
  }

  async function ubSubmitClaim() {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;

    const btn = document.getElementById('ubBtnSubmitCasemix');
    btn.disabled = true;
    ubSetLiveBadge('saving');

    try {
      const reasons = (c.docs || [])
        .filter(d => !d.is_checked)
        .map(d => ({
          checklist_item_id: d.checklist_item_id || null,
          checklist_id: d.checklist_id || null,
          document_name: d.document_name,
          missing_reason: (d.missing_reason || '').trim(),
        }));

      const res = await ubRequest(
        UB_CONFIG.routes.submit.replace('__ID__', c.id),
        'POST',
        { reasons }
      );
      ubReplaceClaim(res.claim);
      ubSetLiveBadge('ok');
      ubToast(res.message || 'Berkas berhasil dikumpulkan ke Casemix.', 'success');
      ubCloseClaimModal();
    } catch (err) {
      ubSetLiveBadge('error');
      ubToast(err.message, 'danger');
      ubValidateSubmitButton(c);
    }
  }

  // ==================== MODAL PICKER DOKUMEN ====================
  function ubOpenDocPickerModal() {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    ubSelectedDocIds.clear();
    document.getElementById('ubDocPickerSearch').value = '';
    ubRenderDocPicker();
    document.getElementById('ubDocPickerModal').classList.add('active');
  }

  function ubCloseDocPickerModal() {
    document.getElementById('ubDocPickerModal').classList.remove('active');
  }

  function ubTogglePickerDoc(id, checked) {
    if (checked) ubSelectedDocIds.add(id);
    else ubSelectedDocIds.delete(id);
  }

  function ubRenderDocPicker() {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    const q = (document.getElementById('ubDocPickerSearch').value || '').toLowerCase().trim();
    const existingIds = new Set((c?.docs || []).map(d => d.checklist_id).filter(Boolean));
    const filtered = ubMasterDocs.filter(d => !q || d.name.toLowerCase().includes(q));
    const list = document.getElementById('ubDocPickerList');

    if (!filtered.length) {
      list.innerHTML = `<div class="py-6 text-center text-xs text-slate-400">Dokumen tidak ditemukan.</div>`;
      return;
    }

    list.innerHTML = filtered.map(d => {
      const already = existingIds.has(d.id);
      const checked = ubSelectedDocIds.has(d.id);
      return `<label class="flex items-center justify-between gap-2 p-2.5 rounded-xl border ${already ? 'bg-slate-50 border-slate-200 opacity-65 cursor-not-allowed' : 'bg-white border-slate-200 hover:border-teal-300 cursor-pointer'}">
        <span class="flex items-center gap-2.5 text-xs font-semibold text-slate-800">
          <input type="checkbox" ${already ? 'checked disabled' : (checked ? 'checked' : '')}
            onchange="ubTogglePickerDoc(${d.id}, this.checked)"
            class="w-4 h-4 rounded accent-teal-700" />
          <span>${ubEsc(d.name)}</span>
        </span>
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${already ? 'bg-slate-200 text-slate-600' : (d.is_mandatory ? 'bg-teal-50 text-teal-700' : 'bg-blue-50 text-blue-700')}">
          ${already ? 'Sudah Ada' : (d.is_mandatory ? 'Wajib' : 'Pendukung')}
        </span>
      </label>`;
    }).join('');
  }

  async function ubSaveSelectedDocs() {
    const c = ubClaims.find(x => x.id === ubActiveClaimId);
    if (!c || ubIsReadOnly(c)) return;
    if (!ubSelectedDocIds.size) {
      ubToast('Pilih minimal satu dokumen terlebih dahulu.', 'info');
      return;
    }

    ubSetLiveBadge('saving');
    try {
      const res = await ubRequest(
        UB_CONFIG.routes.documents.replace('__ID__', c.id),
        'POST',
        { checklist_ids: Array.from(ubSelectedDocIds) }
      );
      const updated = ubReplaceClaim(res.claim);
      ubRenderModalChecklist(updated);
      ubValidateSubmitButton(updated);
      ubSetLiveBadge('ok');
      ubCloseDocPickerModal();
      ubToast('Dokumen tambahan berhasil ditambahkan.', 'success');
    } catch (err) {
      ubSetLiveBadge('error');
      ubToast(err.message, 'danger');
    }
  }

  // Init
  document.addEventListener('DOMContentLoaded', () => {
    ubRenderCalendar();
    ubRenderTable();

    const params = new URLSearchParams(window.location.search);
    const claimParam = Number(params.get('claim'));
    if (claimParam && ubClaims.some(c => c.id === claimParam)) {
      ubOpenClaimModal(claimParam);
    }
  });
</script>
@endsection
