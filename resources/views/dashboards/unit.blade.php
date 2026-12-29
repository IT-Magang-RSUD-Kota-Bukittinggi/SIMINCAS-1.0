<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Admin Unit — SIMINCAS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-teal-50/50 text-slate-800">
  <div class="min-h-screen flex">
    {{-- Sidebar kiri --}}
    @include('layouts.partials.sidebar')

    {{-- Konten kanan: Topbar + Main --}}
    <div class="flex-1 flex flex-col min-w-0">
      <nav class="bg-white border-b border-teal-200 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <span class="font-bold text-lg text-slate-900">SIMINCAS</span>
          <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-teal-700 text-white">
            ADMIN UNIT
          </span>
        </div>

        <div class="flex items-center gap-4 text-sm">
          <div class="text-right">
            <div class="font-semibold text-slate-900">{{ auth()->user()->name }}</div>
            <div class="text-xs text-slate-500">
              NIP: {{ auth()->user()->nip ?? '-' }} • {{ auth()->user()->unit_kerja ?? 'Unit Kerja' }}
            </div>
          </div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
              Logout
            </button>
          </form>
        </div>
      </nav>

      <main class="max-w-5xl w-full mx-auto p-6 space-y-6">
        <div class="bg-white border border-teal-200 rounded-xl p-6">
          <h1 class="text-xl font-bold text-teal-950">Dashboard Admin Unit</h1>
          <p class="text-sm text-slate-600 mt-1">
            Selamat datang, {{ auth()->user()->name }}. Anda login sebagai <strong>admin_unit</strong>.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="bg-white border border-teal-200 rounded-xl p-5">
            <div class="text-xs uppercase text-teal-700 font-semibold">Operasional</div>
            <div class="text-lg font-bold mt-1">Input Data Unit</div>
            <p class="text-xs text-slate-500 mt-1">Placeholder pendataan pelayanan harian unit.</p>
          </div>
          <div class="bg-white border border-teal-200 rounded-xl p-5">
            <div class="text-xs uppercase text-teal-700 font-semibold">Pengajuan</div>
            <div class="text-lg font-bold mt-1">Kirim ke Casemix</div>
            <p class="text-xs text-slate-500 mt-1">Placeholder status berkas yang dikirim.</p>
          </div>
          <div class="bg-white border border-teal-200 rounded-xl p-5">
            <div class="text-xs uppercase text-teal-700 font-semibold">Arsip</div>
            <div class="text-lg font-bold mt-1">Riwayat Unit</div>
            <p class="text-xs text-slate-500 mt-1">Placeholder daftar dokumen unit kerja.</p>
          </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>