{{-- resources/views/dashboard/partials/banner.blade.php --}}
<section
    class="rounded-2xl bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white p-6 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <span
            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-simincas-mist text-simincas-forest">
            Role aktif: {{ $role }}
        </span>
        <h1 class="text-xl sm:text-2xl font-bold mt-2">
            Dashboard {{ str($role)->replace('_', ' ')->title() }}
        </h1>
        <p class="text-sm text-simincas-mist mt-1">
            Selamat datang, {{ auth()->user()->name }}. Panel ditampilkan sesuai hak akses akun Anda.
        </p>
    </div>

    <div class="flex flex-wrap gap-2">
        @if ($role === 'super_admin')
            <a href="#"
                class="px-4 py-2 rounded-xl bg-white text-simincas-forest text-xs font-semibold hover:bg-simincas-mist transition">
                + Kelola User
            </a>
        @elseif ($role === 'verifikator')
            <a href="#"
                class="px-4 py-2 rounded-xl bg-white text-simincas-forest text-xs font-semibold hover:bg-simincas-mist transition">
                Antrean Verifikasi
            </a>
        @else
            <a href="#"
                class="px-4 py-2 rounded-xl bg-white text-simincas-forest text-xs font-semibold hover:bg-simincas-mist transition">
                + Buat Pengajuan
            </a>
        @endif
    </div>
</section>
