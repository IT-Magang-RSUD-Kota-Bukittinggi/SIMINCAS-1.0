<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Dashboard — SIMINCAS')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        simincas: {
                            forest: '#457A4C',
                            leaf: '#64B37C',
                            sprout: '#93D486',
                            mist: '#DCEFC4',
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="min-h-screen bg-[#F4F9EE] text-slate-800 antialiased" x-data="{ sidebarOpen: false, logoutModalOpen: false }">
    @include('layouts.partials.toast')
    
    <div class="min-h-screen flex">
        {{-- Overlay mobile --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

        {{-- Sidebar kiri --}}
        @include('layouts.partials.sidebar')

        {{-- Konten kanan: Topbar + Main --}}
        <div class="flex-1 flex flex-col min-w-0">
            @include('layouts.partials.topbar')

            <main class="max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 space-y-6">
                @include('layouts.partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Modal Konfirmasi Logout --}}
    <div x-show="logoutModalOpen" x-cloak
        @keydown.escape.window="logoutModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
        aria-modal="true" role="dialog">
        <div @click.outside="logoutModalOpen = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="w-full max-w-sm bg-white rounded-2xl border border-simincas-mist shadow-xl p-6 text-center">

            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </div>

            <h3 class="text-base font-extrabold text-slate-900">Konfirmasi Logout</h3>
            <p class="text-xs text-slate-500 mt-1.5">
                Apakah Anda yakin ingin keluar dari aplikasi SIMINCAS?
            </p>

            <div class="mt-6 flex items-center justify-center gap-3">
                <button type="button" @click="logoutModalOpen = false"
                    class="flex-1 px-4 py-2.5 rounded-xl border border-simincas-mist text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                    Batal
                </button>

                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit"
                        class="w-full px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                        Ya, Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>