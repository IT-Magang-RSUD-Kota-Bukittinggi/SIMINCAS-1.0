@php
    /** @var \App\Models\User|null $user */
    $user = auth()->user();
    $role = $user?->role_name;

    $isSuperAdmin = $role === 'super_admin';
    $isCasemix = $role === 'admin_casemix';
    $isUnit = $role === 'admin_unit';

    $dashboardRoute = match ($role) {
        'super_admin' => 'super-admin.dashboard',
        'admin_casemix' => 'casemix.dashboard',
        'admin_unit' => 'unit.dashboard',
        default => 'dashboard',
    };

    $unitOpen = request()->routeIs('unit.poli', 'unit.ranap', 'unit.igd');
@endphp

<aside class="w-64 shrink-0 bg-white border-r border-slate-200 min-h-screen flex flex-col">
    <!-- Brand -->
    <div class="px-5 py-4 border-b border-slate-200">
        <div class="text-base font-bold tracking-tight text-slate-900">SIMINCAS</div>
        <div class="text-xs text-slate-500 mt-0.5">RSUD Kota Bukittinggi</div>
    </div>

    <!-- Navigasi -->
    <nav class="flex-1 px-3 py-4 space-y-1 text-sm" aria-label="Sidebar Navigasi">
        {{-- 1. Dashboard (Semua Role) --}}
        <a
            href="{{ Route::has($dashboardRoute) ? route($dashboardRoute) : '#' }}"
            class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs($dashboardRoute) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}"
        >
            <span>Dashboard</span>
        </a>

        @if ($isSuperAdmin || $isCasemix)
            {{-- 2. Unit (Dropdown: Poli Rawat Jalan, Ranap, IGD) --}}
            <div x-data="{ open: {{ $unitOpen ? 'true' : 'false' }} }" class="space-y-1">
                <button
                    type="button"
                    @click="open = !open"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg font-medium text-slate-700 hover:bg-slate-100 transition"
                >
                    <span>Unit</span>
                    <span class="text-xs text-slate-400" x-text="open ? '−' : '+'"></span>
                </button>

                <div x-show="open" x-cloak class="pl-4 space-y-1 border-l border-slate-200 ml-3">
                    <a
                        href="{{ Route::has('unit.poli') ? route('unit.poli') : '#' }}"
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium {{ request()->routeIs('unit.poli') ? 'bg-sky-50 text-sky-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        Poli Rawat Jalan
                    </a>
                    <a
                        href="{{ Route::has('unit.ranap') ? route('unit.ranap') : '#' }}"
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium {{ request()->routeIs('unit.ranap') ? 'bg-sky-50 text-sky-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        Ranap
                    </a>
                    <a
                        href="{{ Route::has('unit.igd') ? route('unit.igd') : '#' }}"
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium {{ request()->routeIs('unit.igd') ? 'bg-sky-50 text-sky-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        IGD
                    </a>
                </div>
            </div>

            {{-- 3. Laporan --}}
            <a
                href="{{ Route::has('laporan.index') ? route('laporan.index') : '#' }}"
                class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('laporan.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}"
            >
                <span>Laporan</span>
            </a>

            {{-- 4. Kelola Data Berkas --}}
            <a
                href="{{ Route::has('berkas.index') ? route('berkas.index') : '#' }}"
                class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('berkas.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}"
            >
                <span>Kelola Data Berkas</span>
            </a>

            {{-- 5. Kelola Akun (Aktif untuk Super Admin, Terkunci untuk Admin Casemix) --}}
            @if ($isSuperAdmin)
                <a
                    href="{{ Route::has('super-admin.users.index') ? route('super-admin.users.index') : '#' }}"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('super-admin.users.*') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>Kelola Akun</span>
                </a>
            @else
                <div
                    class="flex items-center justify-between px-3 py-2 rounded-lg font-medium text-slate-400 bg-slate-50 border border-slate-200/80 cursor-not-allowed select-none"
                    title="Menu Kelola Akun hanya dapat diakses oleh Super Admin"
                    aria-disabled="true"
                >
                    <span>Kelola Akun</span>
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 font-semibold">
                        Terkunci
                    </span>
                </div>
            @endif
        @elseif ($isUnit)
            {{-- Berkas Unit Menyesuaikan --}}
            <a
                    href="{{ Route::has('unit.berkas') ? route('unit.berkas') : '#' }}"
                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('unit.berkas') ? 'bg-teal-700 text-white' : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span class="truncate">{{ $user?->unitMenuLabel() ?? 'Berkas Unit' }}</span>
                    @if ($user?->unit?->unit_code)
                        <span class="text-[10px] font-mono opacity-75 shrink-0">{{ $user->unit->unit_code }}</span>
                    @endif
                </a>

            {{-- Laporan Unit --}}
            <a
                href="{{ Route::has('unit.laporan') ? route('unit.laporan') : '#' }}"
                class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('unit.laporan') ? 'bg-teal-700 text-white' : 'text-slate-700 hover:bg-slate-100' }}"
            >
                <span>Laporan</span>
            </a>
        @endif
    </nav>

    <!-- Info Role Bawah -->
    <div class="p-4 border-t border-slate-200 text-xs text-slate-500">
        <div class="font-semibold text-slate-700 truncate">{{ $user?->full_name ?? 'Pengguna' }}</div>
        <div class="mt-0.5">Role: <span class="font-mono">{{ $role ?? '-' }}</span></div>
    </div>
</aside>