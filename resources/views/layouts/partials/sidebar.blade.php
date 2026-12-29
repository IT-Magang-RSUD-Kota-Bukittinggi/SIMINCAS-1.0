@php
    $user = auth()->user();

    $unitOpen =
        request()->routeIs('super-admin.unit.*') ||
        request()->routeIs('casemix.unit.*') ||
        request()->routeIs('unit.*');

    $unitSubmenus = [
        [
            'label' => 'Poli Rawat Jalan',
            'route' => 'super-admin.unit.poli',
            'pattern' => 'super-admin.unit.poli',
            'dot' => 'bg-simincas-sprout',
            'badge' => $sidebarCounts['poli'] ?? 0,
        ],
        [
            'label' => 'Ranap',
            'route' => 'super-admin.unit.ranap',
            'pattern' => 'super-admin.unit.ranap',
            'dot' => 'bg-simincas-leaf',
            'badge' => $sidebarCounts['ranap'] ?? 0,
        ],
        [
            'label' => 'IGD',
            'route' => 'super-admin.unit.igd',
            'pattern' => 'super-admin.unit.igd',
            'dot' => 'bg-rose-400',
            'badge' => $sidebarCounts['igd'] ?? 0,
        ],
    ];

    $otherMenus = [
        [
            'label' => 'Laporan',
            'route' => 'super-admin.laporan.index',
            'pattern' => 'super-admin.laporan.*',
        ],
        [
            'label' => 'Kelola Data Berkas',
            'route' => 'super-admin.berkas.index',
            'pattern' => 'super-admin.berkas.*',
        ],
        [
            'label' => 'Kelola Akun',
            'route' => 'super-admin.akun.index',
            'pattern' => 'super-admin.akun.*',
        ],
    ];

    $dashHas = \Illuminate\Support\Facades\Route::has('super-admin.dashboard');
    $dashHref = $dashHas ? route('super-admin.dashboard') : '#';
    $dashActive = $dashHas && request()->routeIs('super-admin.dashboard');
    $dashClass = $dashActive
        ? 'bg-simincas-mist text-simincas-forest font-semibold shadow-sm'
        : 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white';

    $unitBtnClass = $unitOpen
        ? 'bg-simincas-leaf/35 text-white'
        : 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white';

    $unitIssueDot = ($sidebarCounts['unit_issue'] ?? 0) > 0;
    $profileActive = request()->routeIs('profile.*');
    $profileClass = $profileActive
        ? 'bg-simincas-mist text-simincas-forest font-semibold shadow-sm'
        : 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white';
@endphp

<aside x-data="{ unitOpen: {{ $unitOpen ? 'true' : 'false' }} }"
    class="fixed lg:static inset-y-0 left-0 z-40 w-64 shrink-0 bg-simincas-forest text-white flex flex-col transform transition-transform duration-200 ease-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" aria-label="Sidebar navigasi">
    {{-- Brand Header --}}
    <div class="px-5 py-4 border-b border-white/15 flex items-center justify-between">
        <div class="flex items-center gap-3 min-w-0">
            <div
                class="w-10 h-10 rounded-xl bg-simincas-mist text-simincas-forest font-extrabold flex items-center justify-center text-sm shrink-0 shadow-xs">
                S
            </div>
            <div class="min-w-0 leading-tight">
                <div class="font-bold text-sm tracking-wide truncate">RSUD Kota</div>
                <div class="text-xs font-semibold text-simincas-mist truncate">Bukittinggi</div>
            </div>
        </div>

        <button type="button" @click="sidebarOpen = false"
            class="lg:hidden p-1.5 rounded-lg text-simincas-mist hover:bg-white/10 hover:text-white transition"
            aria-label="Tutup sidebar">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Navigasi Utama --}}
    <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">
        <div>
            <div class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-wider text-simincas-mist/75">
                Menu Super Admin
            </div>

            <div class="space-y-1">
                {{-- 1. Dashboard --}}
                <a href="{{ $dashHref }}"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $dashClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-10h8V3h-8v8z" />
                    </svg>
                    <span class="truncate">Dashboard</span>
                </a>

                {{-- 2. Dropdown Unit (Poli Rawat Jalan, Ranap, IGD) --}}
                <div>
                    <button type="button" @click="unitOpen = !unitOpen"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $unitBtnClass }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>Unit</span>
                        </span>

                        <span class="flex items-center gap-2">
                            @if ($unitIssueDot)
                                <span class="relative flex h-2 w-2">
                                    <span
                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-300 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-400"></span>
                                </span>
                            @endif
                            <svg class="w-4 h-4 text-simincas-mist transition-transform duration-200"
                                :class="unitOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </span>
                    </button>

                    <div x-show="unitOpen" x-cloak class="mt-1 pl-4 pr-1 space-y-1">
                        @foreach ($unitSubmenus as $sub)
                            @php
                                $subHas = \Illuminate\Support\Facades\Route::has($sub['route']);
                                $subHref = $subHas ? route($sub['route']) : '#';
                                $subActive = $subHas && request()->routeIs($sub['pattern']);
                                $subClass = $subActive
                                    ? 'bg-simincas-sprout text-simincas-forest font-bold'
                                    : ($subHas
                                        ? 'text-simincas-mist hover:bg-simincas-leaf/30 hover:text-white'
                                        : 'text-white/45 cursor-not-allowed');
                            @endphp
                            <a href="{{ $subHref }}" @if (!$subHas) aria-disabled="true" @endif
                                class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-medium transition {{ $subClass }}">
                                <span class="flex items-center gap-2.5 truncate">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $sub['dot'] }}"></span>
                                    <span class="truncate">{{ $sub['label'] }}</span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-black/20 text-white">
                                    {{ $sub['badge'] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- 3. Laporan, 4. Kelola Data Berkas, 5. Kelola Akun --}}
                @foreach ($otherMenus as $menu)
                    @php
                        $hasRoute = \Illuminate\Support\Facades\Route::has($menu['route']);
                        $href = $hasRoute ? route($menu['route']) : '#';
                        $isActive = $hasRoute && request()->routeIs($menu['pattern']);
                        $menuClass = $isActive
                            ? 'bg-simincas-mist text-simincas-forest font-semibold shadow-sm'
                            : ($hasRoute
                                ? 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white'
                                : 'text-white/45 cursor-not-allowed');
                    @endphp
                    <a href="{{ $href }}" @if (!$hasRoute) aria-disabled="true" @endif
                        class="flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $menuClass }}">
                        <span class="flex items-center gap-3 min-w-0 truncate">
                            <span
                                class="w-2 h-2 rounded-full shrink-0 {{ $isActive ? 'bg-simincas-forest' : 'bg-simincas-sprout' }}"></span>
                            <span class="truncate">{{ $menu['label'] }}</span>
                        </span>

                        @if (!$hasRoute)
                            <span
                                class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 text-simincas-mist/80">Soon</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- Footer User --}}
    <div class="p-4 border-t border-white/15 bg-black/10">
        <div class="flex items-center gap-3">
            <div
                class="w-9 h-9 rounded-full bg-simincas-leaf text-white font-bold text-xs flex items-center justify-center shrink-0 border border-simincas-sprout/60">
                {{ strtoupper(mb_substr($user->name ?? 'SA', 0, 2)) }}
            </div>
            <div class="min-w-0">
                <div class="text-xs font-semibold text-white truncate">{{ $user->name ?? 'Super Admin' }}</div>
                <div class="text-[11px] text-simincas-mist truncate">Super Admin</div>
            </div>
        </div>
    </div>
</aside>
