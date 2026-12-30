@extends('layouts.app')

@section('title', 'Profil Saya — SIMINCAS')

@section('content')
    @php
        $displayName = $user->full_name ?? ($user->name ?? 'Pengguna');
        $initials = strtoupper(mb_substr($displayName, 0, 2));
        $roleRaw = $user->role_name ?? ($user->role ?? 'user');
        $roleVal = strtolower(trim((string) ($roleRaw instanceof \BackedEnum ? $roleRaw->value : $roleRaw)));

        $roleLabel = match ($roleVal) {
            'super_admin' => 'Super Admin',
            'admin_casemix', 'casemix' => 'Admin Casemix',
            'admin_unit' => 'Admin Unit',
            default => ucfirst(str_replace('_', ' ', $roleVal)),
        };

        $hakAkses = match ($roleVal) {
            'super_admin' => 'Seluruh fitur: Dashboard, Unit, Laporan, Kelola Data Berkas, Kelola Akun, dan Log Audit',
            'admin_casemix',
            'casemix'
                => 'Dashboard, Monitoring Unit, Verifikasi & Umpan Balik Berkas, Laporan, Kelola Data Berkas',
            default => 'Dashboard Unit, Kelengkapan Checklist Berkas, Pengumpulan & Tindak Lanjut Revisi',
        };
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div>
            <h1 class="text-xl font-extrabold text-simincas-forest">Profil Saya</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola informasi akun dan keamanan password Anda.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Kolom Kiri: Ringkasan Akun --}}
            <div class="bg-white rounded-2xl border border-simincas-mist p-6 shadow-xs space-y-5 h-fit">
                <div class="flex items-center gap-4">
                    <div
                        class="w-14 h-14 rounded-2xl bg-simincas-forest text-simincas-mist font-extrabold text-lg flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-extrabold text-slate-900 truncate">{{ $displayName }}</h2>
                        <span
                            class="inline-flex mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-simincas-mist text-simincas-forest">
                            {{ $roleLabel }}
                        </span>
                    </div>
                </div>

                <div class="border-t border-simincas-mist/70 pt-4 space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block">Email / Username</span>
                        <span class="font-semibold text-slate-800">{{ $user->email ?? ($user->username ?? '-') }}</span>
                    </div>

                    @if ($unitName)
                        <div>
                            <span class="text-slate-400 block">Unit / Ruangan</span>
                            <span class="font-semibold text-slate-800">{{ $unitName }}</span>
                        </div>
                    @endif

                    <div>
                        <span class="text-slate-400 block">Institusi</span>
                        <span class="font-semibold text-slate-800">RSUD Kota Bukittinggi</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block">Hak Akses</span>
                        <span class="font-medium text-slate-600 leading-relaxed">{{ $hakAkses }}</span>
                    </div>
                </div>

                <div class="border-t border-simincas-mist/70 pt-4">
                    <button type="button" @click="logoutModalOpen = true"
                        class="w-full px-4 py-2.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition cursor-pointer">
                        Keluar dari Akun
                    </button>
                </div>
            </div>

            {{-- Kolom Kanan: Form Edit Profil & Password --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Card 1: Informasi Profil --}}
                <form method="POST" action="{{ route('profile.update') }}"
                    class="bg-white rounded-2xl border border-simincas-mist p-6 shadow-xs space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Informasi Profil</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Perbarui nama lengkap dan kontak yang tampil di aplikasi.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $displayName) }}"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-simincas-mist text-sm focus:outline-none focus:ring-2 focus:ring-simincas-sprout focus:border-simincas-forest">
                            @error('name')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email_readonly" class="block text-xs font-bold text-slate-700 mb-1.5">Email</label>
                            <input type="text" id="email_readonly" value="{{ $user->email ?? '-' }}" disabled
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-500 cursor-not-allowed">
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-700 mb-1.5">No. HP /
                                WhatsApp</label>
                            <input type="text" id="phone" name="phone"
                                value="{{ old('phone', $user->phone ?? '') }}" placeholder="0812-3456-7890"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-simincas-mist text-sm focus:outline-none focus:ring-2 focus:ring-simincas-sprout focus:border-simincas-forest">
                            @error('phone')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>

                {{-- Card 2: Ganti Password --}}
                <form method="POST" action="{{ route('profile.password') }}"
                    class="bg-white rounded-2xl border border-simincas-mist p-6 shadow-xs space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Ganti Password</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Gunakan minimal 6 karakter agar akun tetap aman.</p>
                    </div>

                    <div class="space-y-4">
                        {{-- Password Saat Ini --}}
                        <div x-data="{ show: false }">
                            <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1.5">Password
                                Saat Ini</label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" id="current_password" name="current_password"
                                    required
                                    class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-simincas-mist text-sm focus:outline-none focus:ring-2 focus:ring-simincas-sprout focus:border-simincas-forest">
                                <button type="button" @click="show = !show"
                                    :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-simincas-forest transition cursor-pointer">
                                    <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {{-- Password Baru --}}
                            <div x-data="{ show: false }">
                                <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password
                                    Baru</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" id="password" name="password" required
                                        class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-simincas-mist text-sm focus:outline-none focus:ring-2 focus:ring-simincas-sprout focus:border-simincas-forest">
                                    <button type="button" @click="show = !show"
                                        :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-simincas-forest transition cursor-pointer">
                                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor"
                                            stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor"
                                            stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Konfirmasi Password Baru --}}
                            <div x-data="{ show: false }">
                                <label for="password_confirmation"
                                    class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Password Baru</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" id="password_confirmation"
                                        name="password_confirmation" required
                                        class="w-full pl-3.5 pr-11 py-2.5 rounded-xl border border-simincas-mist text-sm focus:outline-none focus:ring-2 focus:ring-simincas-sprout focus:border-simincas-forest">
                                    <button type="button" @click="show = !show"
                                        :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-simincas-forest transition cursor-pointer">
                                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor"
                                            stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor"
                                            stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition cursor-pointer">
                            Perbarui Password
                        </button>
                    </div>
                    </form>
            </div>

        </div>
    </div>
@endsection
