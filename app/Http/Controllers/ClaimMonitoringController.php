<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClaimMonitoringController extends Controller
{
    public function index(Request $request, string $category = 'Semua'): View
    {
        $categoryKey = match (strtolower(trim($category))) {
            'poli', 'rawat_jalan', 'rawat-jalan' => 'Poli',
            'igd', 'ugd' => 'IGD',
            'ranap', 'rawat_inap', 'rawat-inap', 'rawat inap' => 'Ranap',
            default => 'Semua',
        };

        $monthParam = (string) $request->query('month', Carbon::now('Asia/Jakarta')->format('Y-m'));
        $monthCarbon = Carbon::now('Asia/Jakarta')->startOfMonth();

        if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            try {
                $monthCarbon = Carbon::createFromFormat('Y-m', $monthParam, 'Asia/Jakarta')->startOfMonth();
            } catch (\Throwable) {
                $monthCarbon = Carbon::now('Asia/Jakarta')->startOfMonth();
            }
        }

        $monthParam = $monthCarbon->format('Y-m');
        $monthLabel = $monthCarbon->copy()->locale('id')->translatedFormat('F Y');
        $prevMonth = $monthCarbon->copy()->subMonth()->format('Y-m');
        $nextMonth = $monthCarbon->copy()->addMonth()->format('Y-m');

        $selectedDate = trim((string) $request->query('date', ''));
        $statusFilter = $this->normalizeStatus($request->query('status', ''));
        $unitFilter = $request->query('unit_id');
        $search = trim((string) $request->query('q', ''));

        $unitOptions = DB::table('units')
            ->select('unit_id', 'unit_name', 'unit_type')
            ->orderBy('unit_name')
            ->get();

        // Hitung jumlah per tab berdasarkan unit_type (rawat_jalan -> Poli, igd -> IGD, rawat_inap -> Ranap)
        $categoryRows = DB::table('claim_files as cf')
            ->join('units as u', 'u.unit_id', '=', 'cf.unit_id')
            ->select('u.unit_type', DB::raw('COUNT(*) as total'))
            ->groupBy('u.unit_type')
            ->get();

        $countsByCategory = [
            'Semua' => 0,
            'Poli'  => 0,
            'IGD'   => 0,
            'Ranap' => 0,
        ];

        foreach ($categoryRows as $row) {
            $cnt = (int) $row->total;
            $countsByCategory['Semua'] += $cnt;

            $normalizedType = $this->normalizeUnitType($row->unit_type ?? null);
            if ($normalizedType === 'rawat_jalan') {
                $countsByCategory['Poli'] += $cnt;
            } elseif ($normalizedType === 'igd') {
                $countsByCategory['IGD'] += $cnt;
            } elseif ($normalizedType === 'rawat_inap') {
                $countsByCategory['Ranap'] += $cnt;
            }
        }

        // Query dasar sesuai tab kategori
        $baseQuery = DB::table('claim_files as cf')
            ->join('units as u', 'u.unit_id', '=', 'cf.unit_id');

        $this->applyCategoryFilter($baseQuery, $categoryKey);

        if (!empty($unitFilter)) {
            $baseQuery->where('cf.unit_id', $unitFilter);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('cf.patient_name', 'like', "%{$search}%")
                    ->orWhere('cf.no_rm', 'like', "%{$search}%")
                    ->orWhere('cf.no_sep', 'like', "%{$search}%")
                    ->orWhere('cf.visit_id', 'like', "%{$search}%");
            });
        }

        // Agregat kalender bulanan: issue = semua status selain terverifikasi
        $monthStart = $monthCarbon->copy()->startOfMonth()->toDateString();
        $monthEnd = $monthCarbon->copy()->endOfMonth()->toDateString();

        $calendarAggregates = (clone $baseQuery)
            ->whereBetween('cf.service_date', [$monthStart, $monthEnd])
            ->select(
                DB::raw('DATE(cf.service_date) as service_day'),
                DB::raw('COUNT(*) as total_count'),
                DB::raw("SUM(CASE WHEN LOWER(REPLACE(TRIM(cf.status), '-', '_')) NOT IN ('terverifikasi', 'verified') THEN 1 ELSE 0 END) as issue_count")
            )
            ->groupBy(DB::raw('DATE(cf.service_date)'))
            ->get()
            ->keyBy('service_day');

        $calendarDays = $this->buildCalendarDays($monthCarbon, $calendarAggregates);

        // Query daftar & tabel pemeriksaan berkas
        $claimsQuery = (clone $baseQuery)
            ->leftJoin('claim_file_checklists as cfc', 'cfc.claim_files_id', '=', 'cf.claim_files_id')
            ->select(
                'cf.claim_files_id',
                'cf.unit_id',
                'u.unit_name',
                'u.unit_type',
                'cf.visit_id',
                'cf.no_rm',
                'cf.patient_name',
                'cf.no_sep',
                'cf.service_date',
                'cf.status',
                'cf.general_note',
                DB::raw('COUNT(cfc.checklist_item_id) as checklist_total'),
                DB::raw('SUM(CASE WHEN cfc.is_checked = 1 THEN 1 ELSE 0 END) as checklist_done')
            )
            ->groupBy(
                'cf.claim_files_id',
                'cf.unit_id',
                'u.unit_name',
                'u.unit_type',
                'cf.visit_id',
                'cf.no_rm',
                'cf.patient_name',
                'cf.no_sep',
                'cf.service_date',
                'cf.status',
                'cf.general_note'
            );

        if ($selectedDate !== '') {
            $claimsQuery->whereDate('cf.service_date', $selectedDate);
        }

        if ($statusFilter !== '') {
            $claimsQuery->whereRaw("LOWER(REPLACE(TRIM(cf.status), '-', '_')) = ?", [$statusFilter]);
        }

        $claims = $claimsQuery
            ->orderByDesc('cf.service_date')
            ->orderByDesc('cf.claim_files_id')
            ->get();

        $categoryLabel = match ($categoryKey) {
            'Poli'  => 'Poli (Rawat Jalan)',
            'IGD'   => 'IGD',
            'Ranap' => 'Rawat Inap',
            default => 'Semua Unit',
        };

        $statusLabels = [
            'menunggu_sep'  => 'Menunggu SEP',
            'belum_lengkap' => 'Belum Lengkap',
            'terkumpul'     => 'Terkumpul',
            'perlu_revisi'  => 'Perlu Revisi',
            'terverifikasi' => 'Terverifikasi',
        ];

        return view('dashboards.super-admin-unit', [
            'category'         => $categoryKey,
            'categoryLabel'    => $categoryLabel,
            'statusLabels'     => $statusLabels,
            'monthParam'       => $monthParam,
            'monthLabel'       => $monthLabel,
            'prevMonth'        => $prevMonth,
            'nextMonth'        => $nextMonth,
            'selectedDate'     => $selectedDate,
            'statusFilter'     => $statusFilter,
            'unitFilter'       => $unitFilter,
            'search'           => $search,
            'calendarDays'     => $calendarDays,
            'unitOptions'      => $unitOptions,
            'countsByCategory' => $countsByCategory,
            'claims'           => $claims,
        ]);
    }

    public function poli(Request $request): View
    {
        return $this->index($request, 'Poli');
    }

    public function igd(Request $request): View
    {
        return $this->index($request, 'IGD');
    }

    public function ranap(Request $request): View
    {
        return $this->index($request, 'Ranap');
    }

    private function buildCalendarDays(Carbon $monthCarbon, $aggregates): array
    {
        $gridStart = $monthCarbon->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $monthCarbon->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        $days = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $dateStr = $cursor->toDateString();
            $row = $aggregates->get($dateStr);

            $days[] = [
                'date'     => $dateStr,
                'day'      => $cursor->day,
                'in_month' => $cursor->month === $monthCarbon->month,
                'total'    => $row ? (int) $row->total_count : 0,
                'issue'    => $row ? (int) $row->issue_count : 0,
            ];

            $cursor->addDay();
        }

        return $days;
    }

    private function applyCategoryFilter($query, string $categoryKey): void
    {
        if ($categoryKey === 'Poli') {
            $query->whereRaw("LOWER(REPLACE(TRIM(u.unit_type), '-', '_')) IN (?, ?, ?)", [
                'rawat_jalan',
                'poli',
                'rajal',
            ]);
        } elseif ($categoryKey === 'IGD') {
            $query->whereRaw("LOWER(REPLACE(TRIM(u.unit_type), '-', '_')) IN (?, ?)", [
                'igd',
                'ugd',
            ]);
        } elseif ($categoryKey === 'Ranap') {
            $query->whereRaw("LOWER(REPLACE(TRIM(u.unit_type), '-', '_')) IN (?, ?, ?)", [
                'rawat_inap',
                'ranap',
                'rawat_inap_rs',
            ]);
        }
    }

    private function normalizeUnitType(?string $unitType): string
    {
        $val = strtolower(trim((string) $unitType));
        $val = str_replace(['-', ' '], '_', $val);

        return match ($val) {
            'rawat_jalan', 'poli', 'rajal' => 'rawat_jalan',
            'igd', 'ugd' => 'igd',
            'rawat_inap', 'ranap', 'rawat_inap_rs' => 'rawat_inap',
            default => $val,
        };
    }

    private function normalizeStatus(mixed $value): string
    {
        $raw = $value instanceof \BackedEnum ? $value->value : (string) ($value ?? '');
        $key = strtolower(str_replace([' ', '-'], '_', trim($raw)));

        return match ($key) {
            'waiting_sep', 'menunggu_sep' => 'menunggu_sep',
            'incomplete', 'belum_lengkap' => 'belum_lengkap',
            'submitted', 'collected', 'terkumpul' => 'terkumpul',
            'revision_needed', 'perlu_revisi' => 'perlu_revisi',
            'verified', 'terverifikasi' => 'terverifikasi',
            default => '',
        };
    }
}