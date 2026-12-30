<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MasterChecklist;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BerkasController extends Controller
{
    // Sesuaikan key dengan isi kolom unit_type di database
    private const UNITS = [
        'rawat_jalan' => 'Rawat Jalan',
        'igd'         => 'IGD',
        'rawat_inap'  => 'Rawat Inap',
    ];

    public function index()
    {
        $berkas = MasterChecklist::where('is_active', true)
            ->orderBy('unit_type')
            ->orderBy('checklist_id')
            ->get();

        return view('dashboards.super-admin-berkas', [
    'berkas' => $berkas,
    'units'  => self::UNITS,
]);
    }

    public function store(Request $request)
    {
        MasterChecklist::create($this->validated($request) + [
            'is_active'  => true,
            'created_by' => $request->user()->getKey(),
        ]);

        return back()->with('success', 'Berkas berhasil ditambahkan.');
    }

    public function update(Request $request, MasterChecklist $masterChecklist)
    {
        $masterChecklist->update($this->validated($request));

        return back()->with('success', 'Berkas berhasil diperbarui.');
    }

    public function destroy(MasterChecklist $masterChecklist)
    {
        // Kalau sudah dipakai di klaim, cukup dinonaktifkan agar riwayat aman
        if ($masterChecklist->items()->exists()) {
            $masterChecklist->update(['is_active' => false]);
        } else {
            $masterChecklist->delete();
        }

        return back()->with('success', 'Berkas berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'document_name' => ['required', 'string', 'max:255'],
            'unit_type'     => ['required', Rule::in(array_keys(self::UNITS))],
            'is_mandatory'  => ['required', 'boolean'],
        ]);
    }
}