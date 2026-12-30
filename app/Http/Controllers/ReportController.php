<?php

namespace App\Http\Controllers;

use App\Support\ClaimStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const CATEGORIES = [
        'rawat_jalan' => ['label' => 'Rawat Jalan', 'types' => ['rawat_jalan', 'poli', 'rajal', 'rawat-jalan']],
        'rawat_inap' => ['label' => 'Rawat Inap', 'types' => ['rawat_inap', 'ranap', 'rawat-inap', 'rawat_inap_rs']],
        'igd' => ['label' => 'IGD', 'types' => ['igd', 'ugd']],
    ];

    private function categoryKey(?string $type): string
    {
        $type = strtolower(trim((string) $type));
        $type = str_replace([' ', '-'], '_', $type);

        return match ($type) {
            'rawat_jalan', 'poli', 'rajal' => 'rawat_jalan',
            'rawat_inap', 'ranap', 'rawat_inap_rs' => 'rawat_inap',
            'igd', 'ugd' => 'igd',
            default => 'rawat_jalan',
        };
    }

    private function baseQuery(Request $request)
    {
        abort_unless(
            Schema::hasTable('claim_files') &&
            Schema::hasTable('units') &&
            Schema::hasTable('claim_file_checklists'),
            503,
            'Tabel laporan SIMINCAS belum tersedia.'
        );

        $checklistAgg = DB::table('claim_file_checklists')
            ->select('claim_files_id')
            ->selectRaw('COUNT(*) AS checklist_total')
            ->selectRaw('SUM(CASE WHEN is_checked = 1 THEN 1 ELSE 0 END) AS checklist_done')
            ->selectRaw('SUM(CASE WHEN is_checked = 0 THEN 1 ELSE 0 END) AS checklist_missing')
            ->groupBy('claim_files_id');

        $query = DB::table('claim_files as cf')
            ->join('units as u', 'u.unit_id', '=', 'cf.unit_id')
            ->leftJoinSub($checklistAgg, 'ca', fn ($join) => $join->on('ca.claim_files_id', '=', 'cf.claim_files_id'))
            ->select([
                'cf.claim_files_id', 'cf.visit_id', 'cf.unit_id', 'cf.patient_name',
                'cf.no_rm', 'cf.no_sep', 'cf.service_date', 'cf.status', 'cf.general_note',
                'u.unit_name', 'u.unit_type',
                DB::raw('COALESCE(ca.checklist_total, 0) AS checklist_total'),
                DB::raw('COALESCE(ca.checklist_done, 0) AS checklist_done'),
                DB::raw('COALESCE(ca.checklist_missing, 0) AS checklist_missing'),
            ]);

        if ($request->filled('unit_id')) {
            $query->where('cf.unit_id', $request->integer('unit_id'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('cf.service_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('cf.service_date', '<=', $request->date_to);
        }
        if ($request->filled('status')) {
            $status = ClaimStatus::normalize($request->input('status'));
            $query->where('cf.status', $status);
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($where) use ($term) {
                $where->where('cf.patient_name', 'like', "%{$term}%")
                    ->orWhere('cf.no_rm', 'like', "%{$term}%")
                    ->orWhere('cf.no_sep', 'like', "%{$term}%")
                    ->orWhere('cf.visit_id', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    private function decorate($rows)
    {
        return $rows->map(function ($row) {
            // Snapshot checklist pada claim_file_checklists adalah dasar hitung kelengkapan.
            $row->is_complete = $row->checklist_total > 0
                && (int) $row->checklist_done === (int) $row->checklist_total;
            $row->percentage = $row->checklist_total > 0
                ? (int) round(((int) $row->checklist_done / (int) $row->checklist_total) * 100)
                : 0;
            $row->category_key = $this->categoryKey($row->unit_type);
            $row->category_label = self::CATEGORIES[$row->category_key]['label'];
            $row->status_key = ClaimStatus::normalize($row->status);
            $row->status_label = ClaimStatus::label($row->status_key, $row->status);

            return $row;
        });
    }

    private function filters(Request $request): array
    {
        return [
            'units' => DB::table('units')->orderBy('unit_name')->get(['unit_id', 'unit_name', 'unit_type']),
            'statuses' => ClaimStatus::LABELS,
            'filters' => $request->only('unit_id', 'date_from', 'date_to', 'status', 'q'),
            'routePrefix' => $request->routeIs('casemix.*') ? 'casemix' : 'super-admin',
        ];
    }

    private function summarize($rows): array
    {
        $total = $rows->count();
        $complete = $rows->where('is_complete', true)->count();

        return [
            'total' => $total,
            'complete' => $complete,
            'missing' => $total - $complete,
            'percentage' => $total ? (int) round($complete / $total * 100) : 0,
        ];
    }

    public function index(Request $request)
    {
        return $this->perUnit($request);
    }

    public function perUnit(Request $request)
    {
        $rows = $this->decorate($this->baseQuery($request)->get());
        $groups = $rows->groupBy('category_key')->map(function ($categoryRows, $key) {
            return [
                'key' => $key,
                'label' => self::CATEGORIES[$key]['label'],
                'units' => $categoryRows->groupBy('unit_id')->map(function ($unitRows) {
                    $stats = $this->summarize($unitRows);
                    $first = $unitRows->first();

                    return (object) array_merge($stats, [
                        'unit_id' => $first->unit_id,
                        'unit_name' => $first->unit_name,
                        'unit_type' => $first->unit_type,
                        'status_label' => $stats['percentage'] >= 90 ? 'Baik' : 'Perlu Tindak Lanjut',
                    ]);
                })->sortBy('unit_name')->values(),
            ];
        });

        foreach (array_keys(self::CATEGORIES) as $key) {
            if (! $groups->has($key)) {
                $groups->put($key, [
                    'key' => $key,
                    'label' => self::CATEGORIES[$key]['label'],
                    'units' => collect(),
                ]);
            }
        }

        $overall = $this->summarize($rows);
        $stats = [
            'units' => $rows->pluck('unit_id')->unique()->count(),
            'total' => $overall['total'],
            'complete' => $overall['complete'],
            'percentage' => $overall['percentage'],
        ];

        return view('dashboards.laporan.unit', array_merge(
            $this->filters($request), compact('groups', 'stats')
        ));
    }

    public function perKunjungan(Request $request)
    {
        $paginator = $this->baseQuery($request)
            ->orderBy('u.unit_name')
            ->orderByDesc('cf.service_date')
            ->orderByDesc('cf.claim_files_id')
            ->paginate(40)
            ->withQueryString();

        $decorated = $this->decorate($paginator->getCollection());
        $paginator->setCollection($decorated);

        $byCategory = $decorated->groupBy('category_key');

        return view('dashboards.laporan.kunjungan', array_merge(
            $this->filters($request), compact('paginator', 'byCategory')
        ));
    }

    public function detailUnit(Request $request, int $unit)
    {
        $unitRow = DB::table('units')->where('unit_id', $unit)->first();
        abort_unless($unitRow, 404);

        $claims = $this->decorate(
            $this->baseQuery($request)->where('cf.unit_id', $unit)
                ->orderByDesc('cf.service_date')
                ->orderByDesc('cf.claim_files_id')->get()
        );

        $summary = $this->summarize($claims);
        $checklistRows = DB::table('claim_file_checklists as cfc')
            ->join('claim_files as cf', 'cf.claim_files_id', '=', 'cfc.claim_files_id')
            ->where('cf.unit_id', $unit)
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('cf.service_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('cf.service_date', '<=', $request->date_to))
            ->select('cfc.claim_files_id', 'cfc.document_name', 'cfc.is_checked', 'cfc.missing_reason')
            ->get();

        $issues = $checklistRows->where('is_checked', 0)->filter(fn ($item) => trim((string) $item->missing_reason) !== '');
        $issueCount = $issues->count();
        $issueSummary = $issues->groupBy('document_name')->map(fn ($items) => $items->count());

        $details = $claims->map(function ($claim) use ($checklistRows) {
            $claim->checklists = $checklistRows->where('claim_files_id', $claim->claim_files_id)->values();

            return $claim;
        });

        return view('dashboards.laporan.detail-unit', array_merge(
            $this->filters($request),
            compact('unitRow', 'summary', 'details', 'issueCount', 'issues', 'issueSummary')
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->decorate($this->baseQuery($request)->orderBy('u.unit_name')->orderByDesc('cf.service_date')->get());

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Jenis Unit', 'Unit', 'Tanggal Kunjungan', 'Nama Pasien', 'No. RM', 'No. SEP',
                'Checklist Terpenuhi', 'Total Checklist', 'Kelengkapan', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->category_label, $r->unit_name, $r->service_date, $r->patient_name,
                    $r->no_rm, $r->no_sep, $r->checklist_done, $r->checklist_total,
                    $r->percentage.'%', $r->status_label]);
            }
            fclose($out);
        }, 'laporan-pengumpulan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
