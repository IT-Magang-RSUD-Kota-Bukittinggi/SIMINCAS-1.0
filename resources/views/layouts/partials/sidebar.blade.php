@php
    $user = auth()->user();
    $roleRaw = $user?->role_name ?? $user?->role;
    $roleVal = strtolower(trim((string) ($roleRaw instanceof \BackedEnum ? $roleRaw->value : $roleRaw)));

    if ($roleVal === '') {
        if (request()->routeIs('casemix.*')) {
            $roleVal = 'admin_casemix';
        } elseif (request()->routeIs('unit.*')) {
            $roleVal = 'admin_unit';
        }
    }

    $isSuperAdmin = $roleVal === 'super_admin';
    $isCasemix = in_array($roleVal, ['admin_casemix', 'casemix'], true);
    $isAdminUnit = $roleVal === 'admin_unit';

    $prefix = $isCasemix ? 'casemix' : ($isAdminUnit ? 'unit' : 'super-admin');

    $resolveRoute = static function (string $suffix) use ($prefix, $isCasemix, $isAdminUnit): string {
        $primary = "{$prefix}.{$suffix}";
        if (\Illuminate\Support\Facades\Route::has($primary)) {
            return $primary;
        }

        if ($isCasemix || $isAdminUnit) {
            return '';
        }

        $fallback = "super-admin.{$suffix}";
        return \Illuminate\Support\Facades\Route::has($fallback) ? $fallback : '';
    };

    $unitOpen = request()->routeIs([
        'super-admin.unit.*',
        'casemix.unit.*',
        'unit.*',
    ]);

    $poliCount = (int) ($sidebarCounts['poli'] ?? ($countsByCategory['Poli'] ?? 0));
    $ranapCount = (int) ($sidebarCounts['ranap'] ?? ($countsByCategory['Ranap'] ?? 0));
    $igdCount = (int) ($sidebarCounts['igd'] ?? ($countsByCategory['IGD'] ?? 0));
    $unitIssueDot = (int) ($sidebarCounts['unit_issue'] ?? 0) > 0;

    $unitSubmenus = [
        [
            'label' => 'Poli Rawat Jalan',
            'route' => $resolveRoute('unit.poli'),
            'patterns' => ['super-admin.unit.poli', 'casemix.unit.poli', 'unit.poli'],
            'dot' => 'bg-simincas-sprout',
            'badge' => $poliCount,
        ],
        [
            'label' => 'Ranap',
            'route' => $resolveRoute('unit.ranap'),
            'patterns' => ['super-admin.unit.ranap', 'casemix.unit.ranap', 'unit.ranap'],
            'dot' => 'bg-simincas-leaf',
            'badge' => $ranapCount,
        ],
        [
            'label' => 'IGD',
            'route' => $resolveRoute('unit.igd'),
            'patterns' => ['super-admin.unit.igd', 'casemix.unit.igd', 'unit.igd'],
            'dot' => 'bg-rose-400',
            'badge' => $igdCount,
        ],
    ];

    $otherMenus = [
        [
            'label' => 'Laporan',
            'route' => $resolveRoute('laporan.index'),
            'patterns' => ['super-admin.laporan.*', 'casemix.laporan.*'],
        ],
        [
            'label' => 'Kelola Data Berkas',
            'route' => $resolveRoute('berkas.index'),
            'patterns' => ['super-admin.berkas.*', 'casemix.berkas.*'],
        ],
    ];

    if ($isSuperAdmin) {
        $otherMenus[] = [
            'label' => 'Kelola Akun',
            'route' => $resolveRoute('akun.index'),
            'patterns' => ['super-admin.akun.*'],
        ];
    }

    $dashRouteName = $resolveRoute('dashboard');
    $dashHas = $dashRouteName !== '' && \Illuminate\Support\Facades\Route::has($dashRouteName);
    $dashHref = $dashHas ? route($dashRouteName) : '#';
    $dashActive = $dashHas && request()->routeIs([$dashRouteName, 'super-admin.dashboard', 'casemix.dashboard', 'unit.dashboard']);
    $dashClass = $dashActive
        ? 'bg-simincas-mist text-simincas-forest font-semibold shadow-sm'
        : 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white';

    $unitBtnClass = $unitOpen
        ? 'bg-simincas-leaf/35 text-white'
        : 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white';

    $menuSectionLabel = $isCasemix ? 'Menu Admin Casemix' : ($isAdminUnit ? 'Menu Admin Unit' : 'Menu Super Admin');
    $roleLabel = $isCasemix ? 'Admin Casemix' : ($isAdminUnit ? 'Admin Unit' : 'Super Admin');
    $displayName = $user?->full_name ?? $user?->name ?? $roleLabel;
    $initials = strtoupper(mb_substr($displayName, 0, 2));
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
                {{ $menuSectionLabel }}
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

                @if ($isAdminUnit)
                    {{-- Menu khusus Admin Unit: langsung ke berkas unit masing-masing --}}
                    @php
                        $unitBerkasRoute = $resolveRoute('berkas.index');
                        $unitBerkasHas = $unitBerkasRoute !== '' && \Illuminate\Support\Facades\Route::has($unitBerkasRoute);
                        $unitBerkasHref = $unitBerkasHas ? route($unitBerkasRoute) : '#';
                        $unitBerkasActive = $unitBerkasHas && request()->routeIs('unit.berkas.*');
                        $unitBerkasClass = $unitBerkasActive
                            ? 'bg-simincas-mist text-simincas-forest font-semibold shadow-sm'
                            : 'text-white/90 hover:bg-simincas-leaf/35 hover:text-white';
                        $unitBerkasLabel = $user && method_exists($user, 'unitMenuLabel')
                            ? $user->unitMenuLabel()
                            : 'Berkas Unit';
                        $unitIssueCount = (int) ($sidebarCounts['unit_issue'] ?? 0);
                    @endphp
                    <a href="{{ $unitBerkasHref }}"
                        class="flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $unitBerkasClass }}">
                        <span class="flex items-center gap-3 min-w-0 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span class="truncate">{{ $unitBerkasLabel }}</span>
                        </span>
                        @if ($unitIssueCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white">
                                {{ $unitIssueCount }}
                            </span>
                        @endif
                    </a>
                @else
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
                                    $subHas = $sub['route'] !== '' && \Illuminate\Support\Facades\Route::has($sub['route']);
                                    $subHref = $subHas ? route($sub['route']) : '#';
                                    $subActive = $subHas && request()->routeIs($sub['patterns']);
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

                    {{-- 3. Laporan, 4. Kelola Data Berkas, 5. Kelola Akun (hanya super_admin) --}}
                    @foreach ($otherMenus as $menu)
                        @php
                            $hasRoute = $menu['route'] !== '' && \Illuminate\Support\Facades\Route::has($menu['route']);
                            $href = $hasRoute ? route($menu['route']) : '#';
                            $isActive = $hasRoute && request()->routeIs($menu['patterns']);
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
                @endif
            </div>
        </div>
    </nav>

    {{-- Footer User --}}
    <div class="p-4 border-t border-white/15 bg-black/10">
        <div class="flex items-center gap-3">
            <div
                class="w-9 h-9 rounded-full bg-simincas-leaf text-white font-bold text-xs flex items-center justify-center shrink-0 border border-simincas-sprout/60">
                {{ $initials }}
            </div>
            <div class="min-w-0">
                <div class="text-xs font-semibold text-white truncate">{{ $displayName }}</div>
                <div class="text-[11px] text-simincas-mist truncate">{{ $roleLabel }}</div>
            </div>
        </div>
    </div>
</aside>