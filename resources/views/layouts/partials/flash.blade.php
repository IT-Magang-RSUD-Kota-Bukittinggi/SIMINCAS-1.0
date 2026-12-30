@php
    $flashItems = [];
    if (session('success')) {
        $flashItems[] = ['type' => 'success', 'title' => 'Berhasil', 'message' => session('success')];
    }
    if (session('error')) {
        $flashItems[] = ['type' => 'error', 'title' => 'Gagal', 'message' => session('error')];
    }
    if (session('warning')) {
        $flashItems[] = ['type' => 'warning', 'title' => 'Perhatian', 'message' => session('warning')];
    }
    if (session('info')) {
        $flashItems[] = ['type' => 'info', 'title' => 'Informasi', 'message' => session('info')];
    }
    if ($errors->any()) {
        $flashItems[] = ['type' => 'error', 'title' => 'Validasi Gagal', 'message' => $errors->first()];
    }
@endphp

@foreach ($flashItems as $flash)
    @php
        $styles = match ($flash['type']) {
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            'error' => 'bg-rose-50 border-rose-200 text-rose-900',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
            default => 'bg-sky-50 border-sky-200 text-sky-900',
        };
        $iconBg = match ($flash['type']) {
            'success' => 'bg-emerald-100 text-emerald-700',
            'error' => 'bg-rose-100 text-rose-700',
            'warning' => 'bg-amber-100 text-amber-700',
            default => 'bg-sky-100 text-sky-700',
        };
    @endphp
    <div x-data="{ show: true }" x-show="show" x-transition
        class="flex items-start justify-between gap-3 rounded-2xl border px-4 py-3 shadow-sm {{ $styles }}"
        role="alert">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 {{ $iconBg }}">
                @if ($flash['type'] === 'success')
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                @elseif ($flash['type'] === 'error')
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @else
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @endif
            </span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold uppercase tracking-wide">{{ $flash['title'] }}</p>
                <p class="text-sm font-medium mt-0.5 leading-snug">{{ $flash['message'] }}</p>
            </div>
        </div>
        <button type="button" @click="show = false"
            class="p-1 rounded-lg opacity-60 hover:opacity-100 hover:bg-black/5 transition shrink-0"
            aria-label="Tutup pemberitahuan">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@endforeach
