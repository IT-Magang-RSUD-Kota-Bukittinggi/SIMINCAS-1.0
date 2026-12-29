<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Admin Casemix — SIMINCAS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-sky-50/60 text-slate-800">
  <div class="min-h-screen flex">
    {{-- Sidebar kiri --}}
    @include('layouts.partials.sidebar')

    {{-- Konten kanan: Topbar + Main --}}
    <div class="flex-1 flex flex-col min-w-0">
      <nav class="bg-white border-b border-sky-200 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <span class="font-bold text-lg text-slate-900">SIMINCAS</span>
          <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-700 text-white">
            ADMIN CASEMIX
          </span>
        </div>

        <div class="flex items-center gap-4 text-sm">
          <div class="text-right">
            <div class="font-semibold text-slate-900">{{ auth()->user()->name }}</div>
            <div class="text-xs text-slate-500">
              NIP: {{ auth()->user()->nip ?? '-' }} • {{ auth()->user()->unit_kerja ?? 'Casemix' }}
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
        <div class="bg-white border border-sky-200 rounded-xl p-6">
          <h1 class="text-xl font-bold text-sky-950">Dashboard Admin Casemix</h1>
          <p class="text-sm text-slate-600 mt-1">
            Selamat datang, {{ auth()->user()->name }}. Anda login sebagai <strong>admin_casemix</strong>.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="bg-white border border-sky-200 rounded-xl p-5">
            <div class="text-xs uppercase text-sky-700 font-semibold">Verifikasi</div>
            <div class="text-lg font-bold mt-1">Review Klaim</div>
            <p class="text-xs text-slate-500 mt-1">Placeholder antrean klaim masuk dari unit.</p>
          </div>
          <div class="bg-white border border-sky-200 rounded-xl p-5">
            <div class="text-xs uppercase text-sky-700 font-semibold">Grouper</div>
            <div class="text-lg font-bold mt-1">Koding &amp; Tarif</div>
            <p class="text-xs text-slate-500 mt-1">Placeholder validasi grouping &amp; kelengkapan berkas.</p>
          </div>
          <div class="bg-white border border-sky-200 rounded-xl p-5">
            <div class="text-xs uppercase text-sky-700 font-semibold">Pelaporan</div>
            <div class="text-lg font-bold mt-1">Rekap Casemix</div>
            <p class="text-xs text-slate-500 mt-1">Placeholder rekap bulanan &amp; ekspor laporan.</p>
          </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>