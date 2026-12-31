@extends('layouts.app')

@section('title', 'Kelola Data Berkas — SIMINCAS')
@section('page-title', 'Kelola Data Berkas')

@section('content')
    <div class="kb space-y-6">
        {{-- Header --}}
        <section
            class="rounded-2xl bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-simincas-mist text-simincas-forest">
                    Master Checklist
                </span>
                <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-tight mt-2">
                    Kelola Data Berkas
                </h2>
                <p class="text-xs sm:text-sm text-simincas-mist mt-1">
                    Atur berkas wajib dan berkas pendukung untuk setiap jenis unit pelayanan.
                </p>
            </div>

            <button type="button" onclick="kbForm(this)" data-url="{{ route('super-admin.berkas.store') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-simincas-mist hover:bg-white text-simincas-forest text-xs sm:text-sm font-bold shadow-xs transition shrink-0 cursor-pointer">
                <span>+ Tambah Berkas</span>
            </button>
        </section>

        {{-- Alert --}}
        @if (session('success'))
            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div
                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Summary Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            @foreach ($units as $key => $label)
                <div
                    class="bg-white rounded-2xl border border-simincas-mist shadow-sm p-5 flex flex-col justify-between min-h-[116px]">
                    <span class="text-xs font-bold text-slate-600">{{ $label }}</span>
                    <div class="mt-2">
                        <span class="text-2xl sm:text-[28px] font-extrabold text-simincas-forest tracking-tight">
                            {{ $berkas->where('unit_type', $key)->count() }}
                        </span>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Daftar Berkas per Unit --}}
        <section class="bg-white rounded-2xl border border-simincas-mist shadow-sm overflow-hidden">
            <div
                class="px-5 py-4 border-b border-simincas-mist flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-simincas-forest">Daftar Berkas per Unit</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Berkas wajib merupakan daftar awal. Berkas pendukung dapat dipilih Admin Unit saat mengelola pasien.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <input type="search" id="kbCari" placeholder="Cari nama berkas..." oninput="kbFilter()"
                        class="rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                    <select id="kbUnit" onchange="kbFilter()"
                        class="rounded-xl border border-simincas-mist bg-white px-3.5 py-2 text-xs font-semibold text-simincas-forest focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                        <option value="">Semua Unit</option>
                        @foreach ($units as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[720px] text-sm">
                    <thead>
                        <tr
                            class="bg-simincas-mist/40 border-b border-simincas-mist text-xs uppercase text-simincas-forest">
                            <th class="py-3 px-4">Nama Berkas</th>
                            <th class="py-3 px-4">Jenis Unit</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    @foreach ($units as $key => $label)
                        @php($items = $berkas->where('unit_type', $key))
                        <tbody class="grup divide-y divide-slate-100" data-unit="{{ $key }}">
                            <tr class="bg-simincas-mist/25">
                                <th colspan="4" class="py-2.5 px-4 text-xs font-bold text-simincas-forest tracking-wide">
                                    {{ $label }} ({{ $items->count() }} berkas)
                                </th>
                            </tr>
                            @forelse ($items as $item)
                                <tr class="data hover:bg-simincas-mist/20 transition"
                                    data-nama="{{ $item->document_name }}">
                                    <td class="py-3 px-4 font-semibold text-slate-900">{{ $item->document_name }}</td>
                                    <td class="py-3 px-4 text-xs font-medium text-slate-600">{{ $label }}</td>
                                    <td class="py-3 px-4">
                                        @if ($item->is_mandatory)
                                            <span
                                                class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                Wajib
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                                                Pendukung
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <button type="button" onclick="kbForm(this)"
                                            data-url="{{ route('super-admin.berkas.update', $item) }}"
                                            data-nama="{{ $item->document_name }}" data-unit="{{ $item->unit_type }}"
                                            data-wajib="{{ $item->is_mandatory ? 1 : 0 }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-xl border border-simincas-mist bg-simincas-mist/40 hover:bg-simincas-mist text-simincas-forest text-xs font-bold transition cursor-pointer mr-1.5">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('super-admin.berkas.destroy', $item) }}"
                                            onsubmit="return confirm('Hapus berkas ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 px-4 text-center text-xs text-slate-400">
                                        Belum ada berkas untuk {{ $label }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    @endforeach
                </table>
            </div>
        </section>
    </div>

    <dialog id="kbModal"
        class="rounded-2xl border border-simincas-mist bg-white p-0 shadow-xl w-full max-w-md m-auto backdrop:bg-slate-900/45">
        <form method="POST" id="kbFormEl" class="p-5 sm:p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="fMethod" value="POST">

            <div class="flex items-center justify-between border-b border-simincas-mist pb-3">
                <h3 id="kbJudul" class="text-base font-extrabold text-simincas-forest">Tambah Berkas</h3>
                <button type="button" onclick="kbModal.close()"
                    class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">&times;</button>
            </div>

            <div>
                <label for="fNama" class="block text-xs font-bold text-slate-700 mb-1">Nama berkas</label>
                <input type="text" name="document_name" id="fNama" maxlength="255" required
                    class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
            </div>

            <div>
                <label for="fUnit" class="block text-xs font-bold text-slate-700 mb-1">Jenis unit</label>
                <select name="unit_type" id="fUnit"
                    class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-sm text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                    @foreach ($units as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="fWajib" class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                <select name="is_mandatory" id="fWajib"
                    class="w-full rounded-xl border border-simincas-mist px-3.5 py-2 text-sm text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-simincas-leaf/40">
                    <option value="1">Wajib</option>
                    <option value="0">Pendukung</option>
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="kbModal.close()"
                    class="px-4 py-2 rounded-xl border border-simincas-mist text-xs font-bold text-slate-700 hover:bg-simincas-mist/40 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition cursor-pointer">
                    Simpan
                </button>
            </div>
        </form>
    </dialog>

    <script>
        const kbEl = id => document.getElementById(id);

        function kbFilter() {
            const cari = kbEl('kbCari').value.trim().toLowerCase();
            const unit = kbEl('kbUnit').value;

            document.querySelectorAll('.kb tbody.grup').forEach(grup => {
                let cocok = 0;
                grup.querySelectorAll('tr.data').forEach(tr => {
                    tr.hidden = !tr.dataset.nama.toLowerCase().includes(cari);
                    if (!tr.hidden) cocok++;
                });
                grup.hidden = (unit && grup.dataset.unit !== unit) || (cari !== '' && cocok === 0);
            });
        }

        function kbForm(btn) {
            const d = btn.dataset;
            const edit = d.nama !== undefined;
            kbEl('kbFormEl').action = d.url;
            kbEl('fMethod').value = edit ? 'PUT' : 'POST';
            kbEl('kbJudul').textContent = edit ? 'Edit Berkas' : 'Tambah Berkas';
            kbEl('fNama').value = d.nama || '';
            kbEl('fUnit').value = d.unit || 'rawat_jalan';
            kbEl('fWajib').value = d.wajib || '1';
            kbModal.showModal();
        }
    </script>
@endsection
