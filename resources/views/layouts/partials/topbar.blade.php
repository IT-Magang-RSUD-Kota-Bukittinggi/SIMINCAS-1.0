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

    $initialUnreadNotif = 0;
    if ($user && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
        $initialUnreadNotif = \App\Models\Notification::query()
            ->where('recipient_id', $user->user_id)
            ->where('is_read', false)
            ->count();
    }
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
        <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-simincas-mist/60 border border-simincas-mist text-simincas-forest text-xs">
            <svg class="w-4 h-4 text-simincas-leaf shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium" x-text="dateText"></span>
            <span class="text-simincas-leaf font-bold">&bull;</span>
            <span class="font-mono font-extrabold tabular-nums" x-text="timeText"></span>
        </div>

        {{-- Notification Bell Dropdown --}}
        @if (\Illuminate\Support\Facades\Route::has('notifications.index'))
            <div class="relative"
                x-data="window.simincasNotifications({{ $initialUnreadNotif }}, '{{ route('notifications.index') }}', '{{ route('notifications.read-all') }}', '{{ url('/notifications') }}')"
                x-init="init()"
                @click.outside="open = false">
                <button type="button" @click="toggle()"
                    class="relative p-2.5 rounded-xl border border-simincas-mist text-simincas-forest hover:bg-simincas-mist/50 transition"
                    aria-label="Notifikasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span x-show="unreadCount > 0" x-cloak x-text="unreadCount > 99 ? '99+' : unreadCount"
                        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white tabular-nums"></span>
                </button>

                <div x-show="open" x-cloak x-transition
                    class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-simincas-mist shadow-xl overflow-hidden z-50">
                    <div class="px-4 py-3 bg-simincas-mist/35 border-b border-simincas-mist flex items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-extrabold text-simincas-forest">Notifikasi &amp; Umpan Balik</p>
                            <p class="text-[10px] text-slate-500" x-text="unreadCount > 0 ? unreadCount + ' belum dibaca' : 'Semua sudah dibaca'"></p>
                        </div>
                        <button type="button" x-show="unreadCount > 0" @click="markAllRead()"
                            class="text-[11px] font-bold text-simincas-forest hover:underline">
                            Tandai semua dibaca
                        </button>
                    </div>

                    <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                        <template x-if="loading && items.length === 0">
                            <div class="py-8 text-center text-xs text-slate-400">Memuat notifikasi...</div>
                        </template>
                        <template x-if="!loading && items.length === 0">
                            <div class="py-8 text-center text-xs text-slate-400">Belum ada notifikasi.</div>
                        </template>
                        <template x-for="item in items" :key="item.id">
                            <a :href="item.url" @click.prevent="openItem(item)"
                                class="block px-4 py-3 hover:bg-simincas-mist/25 transition"
                                :class="item.is_read ? 'bg-white' : 'bg-rose-50/40'">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="alertBadgeClass(item.alert_type)"
                                        x-text="item.alert_label"></span>
                                    <span class="text-[10px] text-slate-400 shrink-0" x-text="item.time"></span>
                                </div>
                                <p class="text-xs font-bold text-slate-800 mt-1.5 flex items-center gap-1.5">
                                    <span x-show="!item.is_read" class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                                    <span x-text="item.title" class="truncate"></span>
                                </p>
                                <p class="text-[11px] text-slate-600 mt-0.5 leading-snug line-clamp-2" x-text="item.message"></p>
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        @endif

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
    window.simincasClock = window.simincasClock || function () {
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

    window.simincasNotifications = window.simincasNotifications || function(initialUnread, listUrl, readAllUrl, baseUrl) {
        return {
            open: false,
            loading: false,
            unreadCount: Number(initialUnread || 0),
            items: [],
            csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',

            init() {
                setInterval(() => this.fetchNotifications(true), 30000);
            },

            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.fetchNotifications(false);
                }
            },

            async fetchNotifications(silent = false) {
                if (!silent) this.loading = true;
                try {
                    const res = await fetch(listUrl, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.unreadCount = Number(data.unread_count || 0);
                    this.items = Array.isArray(data.notifications) ? data.notifications : [];
                } catch (e) {
                    // ignore transient network errors during polling
                } finally {
                    if (!silent) this.loading = false;
                }
            },

            async openItem(item) {
                if (!item.is_read) {
                    try {
                        const res = await fetch(`${baseUrl}/${item.id}/read`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrf,
                            },
                        });
                        if (res.ok) {
                            const data = await res.json();
                            item.is_read = true;
                            this.unreadCount = Number(data.unread_count || 0);
                        }
                    } catch (e) {}
                }
                if (item.url && item.url !== '#') {
                    window.location.href = item.url;
                }
            },

            async markAllRead() {
                try {
                    const res = await fetch(readAllUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf,
                        },
                    });
                    if (res.ok) {
                        this.items.forEach(i => { i.is_read = true; });
                        this.unreadCount = 0;
                    }
                } catch (e) {}
            },

            alertBadgeClass(type) {
                const key = String(type || '').toLowerCase();
                if (key === 'revision_needed' || key === 'perlu_revisi') {
                    return 'bg-rose-100 text-rose-800';
                }
                if (key === 'verified' || key === 'terverifikasi') {
                    return 'bg-emerald-100 text-emerald-800';
                }
                if (key === 'resubmitted') {
                    return 'bg-amber-100 text-amber-800';
                }
                if (key === 'submitted') {
                    return 'bg-sky-100 text-sky-800';
                }
                return 'bg-slate-100 text-slate-700';
            },
        };
    };
</script>