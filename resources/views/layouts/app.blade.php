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

<body class="min-h-screen bg-[#F4F9EE] text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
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
</body>

</html>
