{{-- Samakan @extends & @section dengan file dashboard kamu --}}
@extends('layouts.app')

@section('content')
<style>
.kb{color:#0f172a;font-size:13px;padding:24px;max-width:960px;margin:0 auto}
.kb *,.kb-modal *{box-sizing:border-box}
.kb .row{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.kb h1{font-size:19px;font-weight:800;margin:0}
.kb h3{font-size:13px;font-weight:700;margin:0}
.kb p{color:#64748b;margin:4px 0 0;font-size:12px}
.kb .box{background:#fff;border:1px solid #e2e8f0;border-radius:12px}
.kb .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:18px 0}
.kb .card{padding:12px 14px;color:#64748b;font-size:11px}
.kb .card b{display:block;font-size:20px;color:#0f172a;margin-top:4px}
.kb .alert{padding:10px 14px;margin-top:12px;border-radius:8px;background:#ecfdf5;color:#047857}
.kb .alert.err{background:#fff1f2;color:#be123c}
.kb input,.kb select,.kb-modal input,.kb-modal select{border:1px solid #cbd5e1;border-radius:8px;padding:7px 10px;background:#fff}
.kb .scroll{overflow-x:auto;border-top:1px solid #e2e8f0}
.kb table{width:100%;border-collapse:collapse}
.kb th{background:#f8fafc;color:#64748b;font-size:10px;text-transform:uppercase;text-align:left;padding:10px 16px}
.kb td{padding:10px 16px;border-top:1px solid #f1f5f9}
.kb .aksi{text-align:right;white-space:nowrap}
.kb .aksi form{display:inline}
.kb .badge{background:#ecfdf5;color:#0f766e;border-radius:20px;padding:3px 8px;font-size:10px;font-weight:700}
.kb .badge.opsi{background:#f1f5f9;color:#475569}
.kb .link{border:0;background:none;cursor:pointer;font-weight:600;color:#0f766e}
.kb .link.del{color:#e11d48}
.kb .btn,.kb-modal .btn{border:1px solid #cbd5e1;background:#fff;border-radius:8px;padding:9px 14px;font-weight:700;cursor:pointer}
.kb .btn.pri,.kb-modal .btn.pri{background:#0f766e;border-color:#0f766e;color:#fff}
.kb-modal{border:0;border-radius:12px;padding:20px;width:min(360px,92vw);margin:auto}
.kb-modal::backdrop{background:rgba(15,23,42,.4)}
.kb-modal label{display:block;margin-top:10px;font-size:12px}
.kb-modal input[type=text],.kb-modal select{width:100%;margin-top:4px}
</style>

<div class="kb">
    <div class="row">
        <div>
            <h1>Kelola Data Berkas</h1>
            <p>Atur berkas wajib dan berkas pendukung untuk setiap jenis unit pelayanan.</p>
        </div>
        <button type="button" class="btn pri" onclick="kbForm(this)" data-url="{{ route('super-admin.berkas.store') }}">+ Tambah Berkas</button>
    </div>

    @if(session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
    @endif

    <div class="cards">
        @foreach($units as $key => $label)
            <div class="box card">{{ $label }}<b>{{ $berkas->where('unit_type', $key)->count() }}</b></div>
        @endforeach
    </div>

    <div class="box">
        <div class="row" style="padding:14px 16px">
            <div>
                <h3>Daftar Berkas per Unit</h3>
                <p>Berkas wajib merupakan daftar awal. Berkas pendukung dapat dipilih Admin Unit saat mengelola pasien.</p>
            </div>
            <div>
                <input type="search" id="kbCari" placeholder="Cari nama berkas..." oninput="kbFilter()">
                <select id="kbUnit" onchange="kbFilter()">
                    <option value="">Semua Unit</option>
                    @foreach($units as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="scroll">
            <table>
                <thead><tr><th>Nama Berkas</th><th>Jenis Unit</th><th>Kategori</th><th class="aksi">Aksi</th></tr></thead>
                @foreach($units as $key => $label)
    @php($items = $berkas->where('unit_type', $key))
    <tbody class="grup" data-unit="{{ $key }}">
        <tr>
            <th colspan="4" style="background:#ecfdf5;color:#0f766e;font-size:12px">
                {{ $label }} ({{ $items->count() }} berkas)
            </th>
        </tr>
        @forelse($items as $item)
            <tr class="data" data-nama="{{ $item->document_name }}">
                <td>{{ $item->document_name }}</td>
                <td>{{ $label }}</td>
                <td><span class="badge {{ $item->is_mandatory ? '' : 'opsi' }}">{{ $item->is_mandatory ? 'Wajib' : 'Pendukung' }}</span></td>
                <td class="aksi">
                    <button type="button" class="link" onclick="kbForm(this)"
                        data-url="{{ route('super-admin.berkas.update', $item) }}"
                        data-nama="{{ $item->document_name }}"
                        data-unit="{{ $item->unit_type }}"
                        data-wajib="{{ $item->is_mandatory ? 1 : 0 }}">Edit</button>
                    <form method="POST" action="{{ route('super-admin.berkas.destroy', $item) }}" onsubmit="return confirm('Hapus berkas ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="link del">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada berkas untuk {{ $label }}.</td></tr>
        @endforelse
    </tbody>
@endforeach
            </table>
        </div>
    </div>
</div>

<dialog class="kb-modal" id="kbModal">
    <form method="POST" id="kbFormEl">
        @csrf
        <input type="hidden" name="_method" id="fMethod" value="POST">
        <b id="kbJudul">Tambah Berkas</b>
        <label>Nama berkas <input type="text" name="document_name" id="fNama" maxlength="255" required></label>
        <label>Jenis unit
            <select name="unit_type" id="fUnit">
                @foreach($units as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Kategori
            <select name="is_mandatory" id="fWajib">
                <option value="1">Wajib</option>
                <option value="0">Pendukung</option>
            </select>
        </label>
        <div style="margin-top:16px;text-align:right">
            <button type="button" class="btn" onclick="kbModal.close()">Batal</button>
            <button type="submit" class="btn pri">Simpan</button>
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
    kbEl('kbModal').showModal();
}
</script>
@endsection