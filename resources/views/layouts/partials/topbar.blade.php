@php
    $user = auth()->user();
    $userName = $user->name ?? 'Admin';

    $rawRole =
        $user->role ??
        ($user->role_name ??
            ((method_exists($user, 'getRoleName') ? $user->getRoleName() : null) ??
                (request()->is('super-admin/*')
                    ? 'super_admin'
                    : (request()->is('casemix/*')
                        ? 'admin_casemix'
                        : 'admin_unit'))));

    $roleLabel = match ($rawRole) {
        'super_admin', 'Super Admin' => 'Super Admin',
        'admin_casemix', 'Admin Casemix' => 'Admin Casemix',
        default => 'Admin Unit',
    };

    $displayName = $user?->full_name ?? ($user?->name ?? $roleLabel);
    $initials = strtoupper(mb_substr($displayName, 0, 2));
    $pageTitle = trim($__env->yieldContent('page-title', 'Dashboard'));
@endphp


<header x-data="window.simincasClock()" x-init="start()"
    class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-simincas-mist px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
    {{-- Kiri: Tombol Sidebar Mobile + Judul Halaman --}}
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" @click="sidebarOpen = true"
            class="lg:hidden p-2 rounded-xl border border-simincas-mist text-simincas-forest hover:bg-simincas-mist/60 transition"
            aria-label="Buka sidebar">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="min-w-0">
            <h1 class="text-base sm:text-lg font-extrabold text-simincas-forest truncate">
                {{ $pageTitle }}
            </h1>
        </div>
    </div>

    {{-- Kanan: Tanggal + Jam Berjalan (Detik Real-Time) + Profil --}}
    <div class="flex items-center gap-3 shrink-0">
        <div
            class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-simincas-mist/60 border border-simincas-mist text-simincas-forest text-xs">
            <svg class="w-4 h-4 text-simincas-leaf shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium" x-text="dateText"></span>
            <span class="text-simincas-leaf font-bold">&bull;</span>
            <span class="font-mono font-extrabold tabular-nums" x-text="timeText"></span>
        </div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open"
                class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-xl border border-simincas-mist hover:bg-simincas-mist/40 transition">
                <span
                    class="w-8 h-8 rounded-lg bg-simincas-forest text-white font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </span>
                <span class="hidden md:block text-left leading-tight">
                    <span
                        class="block text-xs font-bold text-slate-800 truncate max-w-[140px]">{{ $displayName }}</span>
                    <span class="block text-[10px] font-semibold text-simincas-leaf">{{ $roleLabel }}</span>
                </span>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div x-show="open" x-cloak x-transition
                class="absolute right-0 mt-2 w-48 rounded-xl bg-white border border-simincas-mist shadow-lg py-1.5 z-50">
                <a href="{{ route('profile.edit') }}"
                    class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-simincas-mist/50 hover:text-simincas-forest">
                    Profil Saya
                </a>

                @if (\Illuminate\Support\Facades\Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="button" @click.prevent="logoutModalOpen = true"
                            class="w-full text-left px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                            Keluar
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</header>

<script>
    window.simincasClock = window.simincasClock || function() {
        return {
            dateText: '',
            timeText: '--:--:-- WIB',
            timer: null,
            start() {
                const update = () => {
                    const now = new Date();
                    this.dateText = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        weekday: 'short',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    }).format(now);

                    this.timeText = new Intl.DateTimeFormat('en-GB', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    }).format(now) + ' WIB';
                };
                update();
                if (this.timer) clearInterval(this.timer);
                this.timer = setInterval(update, 1000);
            },
        };
    };
</script>
