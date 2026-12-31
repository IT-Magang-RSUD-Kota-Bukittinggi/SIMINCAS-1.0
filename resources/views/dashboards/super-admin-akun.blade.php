@extends('layouts.app')

@section('title', 'Kelola Akun — SIMINCAS')
@section('page-title', 'Kelola Akun')

@section('content')
    @php
        $users = $users ?? collect();
        $units = $units ?? collect();
        $unitTypes = $unitTypes ?? collect();
        $unitTypeFilter = (string) ($unitTypeFilter ?? '');
        $search = (string) ($search ?? '');

        $roles = [
            'super_admin' => 'Super Admin',
            'admin_casemix' => 'Admin Casemix',
            'admin_unit' => 'Admin Unit',
        ];
        $editableRoles = [
            'admin_casemix' => 'Admin Casemix',
            'admin_unit' => 'Admin Unit',
        ];
        $currentUserId = (int) (auth()->user()?->user_id ?? (auth()->id() ?? 0));

        $formatUnitTypeLabel = static function (string $key): string {
            return $key === '__no_unit__' ? 'Tanpa Unit (Manajemen Sistem)' : $key;
        };

        $groupedUsers = collect($users)
            ->groupBy(function ($u) {
                $unitType = trim((string) ($u->unit?->unit_type ?? ''));
                return $unitType !== '' ? $unitType : 'Tanpa Unit (Manajemen Sistem)';
            })
            ->sortKeys();

        $totalUsers = collect($users)->count();
        $groupedUnits = $units->groupBy(fn($u) => trim((string) ($u->unit_type ?? 'Lainnya')));
    @endphp

    <div x-data="{
        createOpen: false,
        editOpen: false,
        createRole: 'admin_unit',
        editData: { user_id: '', full_name: '', username: '', role_name: 'admin_unit', unit_id: '', is_active: true, is_self: false },
        openEdit(user) {
            this.editData = { ...user };
            this.editOpen = true;
        }
    }" class="space-y-6">
        {{-- Header --}}
        <section
            class="rounded-2xl bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-simincas-mist text-simincas-forest">
                    Administrasi Pengguna
                </span>
                <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-tight mt-2">
                    Kelola Akun
                </h2>
                <p class="text-xs sm:text-sm text-simincas-mist mt-1">
                    Tambah, ubah, nonaktifkan, atau hapus akun Admin Casemix dan Admin Unit.
                </p>
            </div>

            <button type="button" @click="createOpen = true"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-simincas-mist hover:bg-white text-simincas-forest text-xs sm:text-sm font-bold transition shadow-xs shrink-0 cursor-pointer whitespace-nowrap">
                <span>+ Tambah Akun</span>
            </button>
        </section>

        {{-- Alert --}}
        @if (session('status'))
            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter unit_type & Pencarian --}}
        <section class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('super-admin.akun.index', array_filter(['q' => $search !== '' ? $search : null])) }}"
                    class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border transition whitespace-nowrap {{ $unitTypeFilter === '' ? 'bg-simincas-forest text-white border-simincas-forest' : 'bg-white text-slate-700 border-simincas-mist hover:bg-simincas-mist/50' }}">
                    Semua Unit Type
                </a>

                @foreach ($unitTypes as $typeKey)
                    @php
                        $isSelected = $unitTypeFilter === $typeKey;
                        $chipUrl = route(
                            'super-admin.akun.index',
                            array_filter([
                                'unit_type' => $typeKey,
                                'q' => $search !== '' ? $search : null,
                            ]),
                        );
                    @endphp
                    <a href="{{ $chipUrl }}"
                        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border transition whitespace-nowrap {{ $isSelected ? 'bg-simincas-forest text-white border-simincas-forest' : 'bg-white text-slate-700 border-simincas-mist hover:bg-simincas-mist/50' }}">
                        {{ $formatUnitTypeLabel($typeKey) }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('super-admin.akun.index') }}"
                class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
                <select name="unit_type"
                    class="rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs font-semibold text-simincas-forest focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                    <option value="">(Semua unit_type)</option>
                    @foreach ($unitTypes as $typeKey)
                        <option value="{{ $typeKey }}" @selected($unitTypeFilter === $typeKey)>
                            {{ $formatUnitTypeLabel($typeKey) }}
                        </option>
                    @endforeach
                </select>

                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau username..."
                    class="rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs text-slate-800 flex-1 min-w-[200px] focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="rounded-xl bg-simincas-forest text-white text-xs font-bold px-4 py-2 hover:bg-[#37633D] transition cursor-pointer whitespace-nowrap">
                        Terapkan
                    </button>

                    @if ($unitTypeFilter !== '' || $search !== '')
                        <a href="{{ route('super-admin.akun.index') }}"
                            class="rounded-xl border border-simincas-mist px-3.5 py-2 text-xs font-semibold text-simincas-forest hover:bg-simincas-mist/50 whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Akun Terkelompok berdasarkan unit_type --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between px-1 gap-2">
                <h3 class="text-sm font-bold text-simincas-forest">Daftar Akun Pengguna</h3>
                <span
                    class="px-3 py-1 rounded-full text-xs font-bold bg-simincas-mist text-simincas-forest whitespace-nowrap shrink-0">
                    Total {{ $totalUsers }} akun
                </span>
            </div>

            @forelse ($groupedUsers as $groupName => $groupItems)
                <div class="bg-white rounded-2xl border border-simincas-mist shadow-sm overflow-hidden">
                    <div
                        class="px-5 py-3.5 bg-simincas-mist/35 border-b border-simincas-mist flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-simincas-forest shrink-0"></span>
                            <h4 class="text-sm font-bold text-simincas-forest truncate">{{ $groupName }}</h4>
                        </div>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-simincas-forest border border-simincas-mist whitespace-nowrap shrink-0">
                            {{ $groupItems->count() }} akun
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[820px] text-sm">
                            <thead>
                                <tr
                                    class="bg-simincas-mist/20 border-b border-simincas-mist text-xs uppercase text-simincas-forest">
                                    <th class="py-3 px-4">Nama Lengkap</th>
                                    <th class="py-3 px-4">Username</th>
                                    <th class="py-3 px-4">Role</th>
                                    <th class="py-3 px-4">Unit</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($groupItems as $u)
                                    @php
                                        $roleKey = $u->role_name ?? '-';
                                        $active = (bool) ($u->is_active ?? false);
                                        $isSelf = $currentUserId === (int) $u->user_id;

                                        $editPayload = json_encode(
                                            [
                                                'user_id' => $u->user_id,
                                                'full_name' => $u->full_name,
                                                'username' => $u->username,
                                                'role_name' => $u->role_name,
                                                'unit_id' => $u->unit_id ?? '',
                                                'is_active' => $active,
                                                'is_self' => $isSelf,
                                            ],
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP,
                                        );
                                    @endphp
                                    <tr class="hover:bg-simincas-mist/20 transition">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-slate-900">
                                                {{ $u->full_name ?? '-' }}
                                                @if ($isSelf)
                                                    <span
                                                        class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-simincas-mist text-simincas-forest">
                                                        Anda
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-xs text-slate-700">{{ $u->username ?? '-' }}
                                        </td>
                                        <td class="py-3 px-4 text-xs font-semibold text-slate-700">
                                            {{ $roles[$roleKey] ?? $roleKey }}</td>
                                        <td class="py-3 px-4 text-xs text-slate-600">{{ $u->unit->unit_name ?? '-' }}</td>
                                        <td class="py-3 px-4">
                                            <span
                                                class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap {{ $active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ $active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                                                <button type="button" @click="openEdit({{ $editPayload }})"
                                                    class="px-2.5 py-1.5 rounded-lg border border-simincas-mist bg-simincas-mist/40 hover:bg-simincas-mist text-simincas-forest text-xs font-bold transition cursor-pointer">
                                                    Edit
                                                </button>

                                                @unless ($isSelf)
                                                    <form method="POST"
                                                        action="{{ route('super-admin.akun.toggle', $u->user_id) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                            class="px-2.5 py-1.5 rounded-lg border {{ $active ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }} text-xs font-bold transition cursor-pointer">
                                                            {{ $active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>

                                                    <form method="POST"
                                                        action="{{ route('super-admin.akun.destroy', $u->user_id) }}"
                                                        onsubmit="return confirm('Yakin ingin menghapus akun {{ $u->username }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold transition cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @else
                                                    <span
                                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-500 text-[11px] font-semibold">
                                                        Akun Aktif
                                                    </span>
                                                @endunless
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div
                    class="bg-white rounded-2xl border border-simincas-mist shadow-sm py-8 text-center text-xs text-slate-400">
                    Belum ada data akun.
                </div>
            @endforelse
        </section>

        {{-- Modal Tambah Akun --}}
        <template x-teleport="body">
            <div x-show="createOpen" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div @click.away="createOpen = false"
                    class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-simincas-mist overflow-hidden">
                    <div class="px-5 py-4 border-b border-simincas-mist flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-simincas-forest">Tambah Akun Baru</h3>
                        <button type="button" @click="createOpen = false"
                            class="text-slate-400 hover:text-slate-700 text-lg leading-none cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('super-admin.akun.store') }}" class="p-5 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="full_name" required
                                class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Username</label>
                            <input type="text" name="username" required
                                class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                            <input type="password" name="password" required minlength="6"
                                class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Role</label>
                            <select name="role_name" x-model="createRole"
                                class="w-full rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                                @foreach ($editableRoles as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Unit</label>
                            <select name="unit_id"
                                class="w-full rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                                <option value="">-- Pilih Unit --</option>
                                @foreach ($groupedUnits as $type => $items)
                                    <optgroup label="{{ $type }}">
                                        @foreach ($items as $unit)
                                            <option value="{{ $unit->unit_id }}">{{ $unit->unit_name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked
                                class="rounded border-simincas-mist text-simincas-forest">
                            <span>Aktifkan akun</span>
                        </label>

                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" @click="createOpen = false"
                                class="px-4 py-2 rounded-xl border border-simincas-mist text-xs font-bold text-slate-700 hover:bg-simincas-mist/40 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-4 py-2 rounded-xl bg-simincas-forest text-white text-xs font-bold hover:bg-[#37633D] transition cursor-pointer">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Modal Edit Akun --}}
        <template x-teleport="body">
            <div x-show="editOpen" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div @click.away="editOpen = false"
                    class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-simincas-mist overflow-hidden">
                    <div class="px-5 py-4 border-b border-simincas-mist flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-simincas-forest">Edit Akun</h3>
                        <button type="button" @click="editOpen = false"
                            class="text-slate-400 hover:text-slate-700 text-lg leading-none cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" :action="'/super-admin/akun/' + editData.user_id" class="p-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="full_name" x-model="editData.full_name" required
                                class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Username</label>
                            <input type="text" name="username" x-model="editData.username" required
                                class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru <span
                                    class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span></label>
                            <input type="password" name="password" minlength="6"
                                class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        </div>

                        <template x-if="!editData.is_self">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Role</label>
                                    <select name="role_name" x-model="editData.role_name"
                                        class="w-full rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                                        @foreach ($editableRoles as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Unit</label>
                                    <select name="unit_id" x-model="editData.unit_id"
                                        class="w-full rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                                        <option value="">-- Pilih Unit --</option>
                                        @foreach ($groupedUnits as $type => $items)
                                            <optgroup label="{{ $type }}">
                                                @foreach ($items as $unit)
                                                    <option value="{{ $unit->unit_id }}">{{ $unit->unit_name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer"
                            x-show="!editData.is_self">
                            <input type="checkbox" name="is_active" value="1" x-model="editData.is_active"
                                class="rounded border-simincas-mist text-simincas-forest">
                            <span>Akun aktif</span>
                        </label>
                        <template x-if="editData.is_self">
                            <input type="hidden" name="is_active" value="1">
                        </template>

                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" @click="editOpen = false"
                                class="px-4 py-2 rounded-xl border border-simincas-mist text-xs font-bold text-slate-700 hover:bg-simincas-mist/40 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-4 py-2 rounded-xl bg-simincas-forest text-white text-xs font-bold hover:bg-[#37633D] transition cursor-pointer">
                                Perbarui
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>
@endsection
