@php
    $toastMessage = session('password_updated_popup') ?? (session('success') ?? session('status'));

    if ($toastMessage === 'profile-updated') {
        $toastMessage = 'Profil berhasil diperbarui.';
    }

    $toastType = $errors->any() ? 'error' : 'success';
    $toastText = $errors->any() ? $errors->first() : $toastMessage;
@endphp

@if ($toastText)
    <div x-data="{
        show: true,
        progress: 100,
        timer: null,
        init() {
            const duration = 4500;
            const step = 50;
            const decrement = (step / duration) * 100;
            this.timer = setInterval(() => {
                this.progress -= decrement;
                if (this.progress <= 0) {
                    this.close();
                }
            }, step);
        },
        close() {
            this.show = false;
            clearInterval(this.timer);
        }
    }" x-show="show" x-cloak x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-6 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0 scale-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 translate-x-6 scale-95"
        class="fixed top-5 right-5 z-50 w-full max-w-sm overflow-hidden rounded-2xl border shadow-xl backdrop-blur-md {{ $toastType === 'error' ? 'bg-white/95 border-rose-200' : 'bg-white/95 border-simincas-mist' }}"
        role="status" aria-live="polite">

        <div class="p-4 flex items-start gap-3">
            <div
                class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $toastType === 'error' ? 'bg-rose-100 text-rose-600' : 'bg-simincas-mist text-simincas-forest' }}">
                @if ($toastType === 'error')
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <p
                    class="text-xs font-extrabold {{ $toastType === 'error' ? 'text-rose-700' : 'text-simincas-forest' }}">
                    {{ $toastType === 'error' ? 'Gagal Memperbarui' : 'Berhasil' }}
                </p>
                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                    {{ $toastText }}
                </p>
            </div>

            <button type="button" @click="close()" aria-label="Tutup notifikasi"
                class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="h-1 w-full bg-slate-100">
            <div class="h-full transition-all duration-75 {{ $toastType === 'error' ? 'bg-rose-500' : 'bg-simincas-leaf' }}"
                :style="`width: ${Math.max(0, progress)}%`"></div>
        </div>
    </div>
@endif
