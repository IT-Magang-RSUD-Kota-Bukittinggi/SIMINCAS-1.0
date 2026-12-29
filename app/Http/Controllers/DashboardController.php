<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private function sidebarCounts(): array
    {
        $counts = [
            'poli' => 0,
            'ranap' => 0,
            'igd' => 0,
            'unit_issue' => 0,
        ];

        if (! Schema::hasTable('claim_files')) {
            return $counts;
        }

        $statusNormExpr = "LOWER(REPLACE(REPLACE(TRIM(status), '-', '_'), ' ', '_'))";
        $counts['unit_issue'] = DB::table('claim_files')
            ->whereNotIn(DB::raw($statusNormExpr), ['terverifikasi', 'verified'])
            ->count();

        if (Schema::hasTable('units') && Schema::hasColumn('claim_files', 'unit_id')) {
            $typeCol = Schema::hasColumn('units', 'unit_type')
                ? 'u.unit_type'
                : (Schema::hasColumn('units', 'kategori') ? 'u.kategori' : null);

            if ($typeCol !== null) {
                $base = DB::table('claim_files as cf')
                    ->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');

                $typeNormExpr = "LOWER(REPLACE(REPLACE(TRIM({$typeCol}), '-', '_'), ' ', '_'))";

                $counts['poli'] = (clone $base)
                    ->whereIn(DB::raw($typeNormExpr), ['poli', 'rawat_jalan', 'rajal'])
                    ->count();

                $counts['ranap'] = (clone $base)
                    ->whereIn(DB::raw($typeNormExpr), ['ranap', 'rawat_inap', 'rawat_inap_rs'])
                    ->count();

                $counts['igd'] = (clone $base)
                    ->whereIn(DB::raw($typeNormExpr), ['igd', 'ugd'])
                    ->count();
            }
        }

        return $counts;
    }

    public function superAdmin(Request $request)
    {
        $sidebarCounts = $this->sidebarCounts();

        $deadline = Carbon::now('Asia/Jakarta')->setTime(16, 0, 0);
        $deadlineIso = $deadline->toIso8601String();
        $deadlineLabel = $deadline->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

        $summary = [
            'total_pasien' => 0,
            'poli' => $sidebarCounts['poli'],
            'ranap' => $sidebarCounts['ranap'],
            'igd' => $sidebarCounts['igd'],
            'terkumpul' => 0,
            'belum_lengkap' => 0,
            'belum_diserahkan' => 0,
        ];

        $activities = [];
        $feedbacks = [];

        if (! Schema::hasTable('claim_files')) {
            return view('dashboards.super-admin', [
                'role' => 'super_admin',
                'sidebarCounts' => $sidebarCounts,
                'summary' => $summary,
                'activities' => $activities,
                'feedbacks' => $feedbacks,
                'deadlineAt' => $deadlineIso,
                'deadlineLabel' => $deadlineLabel,
            ]);
        }

        $summary['total_pasien'] = DB::table('claim_files')->count();
        $summary['terkumpul'] = DB::table('claim_files')
            ->whereIn('status', ['Terkumpul', 'Terverifikasi'])
            ->count();
        $summary['belum_lengkap'] = DB::table('claim_files')
            ->whereIn('status', ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'])
            ->count();
        $summary['belum_diserahkan'] = DB::table('claim_files')
            ->where('status', 'Siap Kumpul')
            ->count();

        $hasUnits = Schema::hasTable('units');
        $unitNameExpr = $hasUnits && Schema::hasColumn('units', 'unit_name')
            ? 'u.unit_name'
            : ($hasUnits && Schema::hasColumn('units', 'name') ? 'u.name' : DB::raw("'-'"));

        $baseJoin = DB::table('claim_files as cf');
        if ($hasUnits) {
            $baseJoin->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');
        }

        $routeUrl = Route::has('casemix.dashboard') ? route('casemix.dashboard') : '#';

        $activities = (clone $baseJoin)
            ->select([
                'cf.claim_files_id',
                'cf.patient_name',
                'cf.no_rm',
                'cf.service_date',
                'cf.status',
                'cf.updated_at',
                DB::raw($unitNameExpr . ' as unit_name'),
            ])
            ->orderByDesc('cf.updated_at')
            ->orderByDesc('cf.claim_files_id')
            ->limit(5)
            ->get()
            ->map(function ($row) use ($routeUrl) {
                $unit = $row->unit_name ?? '-';
                $nama = $row->patient_name ?? '-';
                $rm = $row->no_rm ?? '-';
                $tanggal = $row->service_date ? substr((string) $row->service_date, 0, 10) : '-';
                $status = $row->status ?? 'Belum Lengkap';

                return [
                    'title' => "{$unit} — {$nama} ({$status})",
                    'time' => "RM {$rm} • {$tanggal}",
                    'unit' => $unit,
                    'nama' => $nama,
                    'rm' => $rm,
                    'tanggal' => $tanggal,
                    'status' => $status,
                    'url' => $routeUrl,
                ];
            })
            ->toArray();

        $feedbackQuery = (clone $baseJoin)
            ->whereIn('cf.status', ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'])
            ->select([
                'cf.claim_files_id',
                'cf.patient_name',
                'cf.no_rm',
                'cf.service_date',
                'cf.status',
                'cf.general_note',
                DB::raw($unitNameExpr . ' as unit_name'),
            ]);

        if (Schema::hasTable('claim_feedbacks')) {
            $latestFeedbackSub = DB::table('claim_feedbacks as fb1')
                ->select('fb1.claim_files_id', 'fb1.message')
                ->whereRaw('fb1.feedback_id = (
                    SELECT MAX(fb2.feedback_id)
                    FROM claim_feedbacks fb2
                    WHERE fb2.claim_files_id = fb1.claim_files_id
                )');

            $feedbackQuery
                ->leftJoinSub($latestFeedbackSub, 'lfb', 'lfb.claim_files_id', '=', 'cf.claim_files_id')
                ->addSelect('lfb.message as feedback_message');
        }

        $feedbacks = $feedbackQuery
            ->orderByDesc('cf.updated_at')
            ->orderByDesc('cf.claim_files_id')
            ->limit(10)
            ->get()
            ->map(function ($row) use ($routeUrl) {
                $status = $row->status ?? 'Perlu Revisi';
                $pesan = $row->feedback_message
                    ?? $row->general_note
                    ?? ($status === 'Menunggu SEP'
                        ? 'Nomor SEP belum diisi.'
                        : 'Masih terdapat dokumen yang perlu dilengkapi.');

                return [
                    'nama' => $row->patient_name ?? '-',
                    'rm' => $row->no_rm ?? '-',
                    'unit' => $row->unit_name ?? '-',
                    'status' => $status,
                    'tanggal' => $row->service_date ? substr((string) $row->service_date, 0, 10) : '-',
                    'pesan' => $pesan,
                    'url' => $routeUrl,
                ];
            })
            ->toArray();

        return view('dashboards.super-admin', [
            'role' => 'super_admin',
            'sidebarCounts' => $sidebarCounts,
            'summary' => $summary,
            'activities' => $activities,
            'feedbacks' => $feedbacks,
            'deadlineAt' => $deadlineIso,
            'deadlineLabel' => $deadlineLabel,
        ]);
    }

    public function unitCategory(Request $request)
    {
        $category = $request->route('category', 'Semua');
        $sidebarCounts = $this->sidebarCounts();

        $monthParam = $request->query('month');
        $selectedDate = $request->query('date');
        $statusFilter = $request->query('status');
        $unitFilter = $request->query('unit_id');
        $search = trim((string) $request->query('q', ''));

        $monthStart = Carbon::now('Asia/Jakarta')->startOfMonth();
        if (is_string($monthParam) && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            try {
                $monthStart = Carbon::createFromFormat('Y-m', $monthParam, 'Asia/Jakarta')->startOfMonth();
            } catch (\Throwable) {
                $monthStart = Carbon::now('Asia/Jakarta')->startOfMonth();
            }
        }
        $monthEnd = (clone $monthStart)->endOfMonth();

        $prevMonth = (clone $monthStart)->subMonth()->format('Y-m');
        $nextMonth = (clone $monthStart)->addMonth()->format('Y-m');
        $monthLabel = $monthStart->copy()->locale('id')->translatedFormat('F Y');

        $claims = collect();
        $calendarVisits = [];
        $unitOptions = collect();
        $countsByCategory = [
            'Semua' => 0,
            'Poli' => $sidebarCounts['poli'],
            'IGD' => $sidebarCounts['igd'],
            'Ranap' => $sidebarCounts['ranap'],
        ];

        $hasClaimFiles = Schema::hasTable('claim_files');
        $hasUnits = Schema::hasTable('units');

        if ($hasUnits) {
            $unitNameCol = Schema::hasColumn('units', 'unit_name') ? 'unit_name' : 'name';
            $unitOptions = DB::table('units')
                ->select('unit_id', DB::raw($unitNameCol . ' as unit_name'))
                ->orderBy($unitNameCol)
                ->get();
        }

        if ($hasClaimFiles) {
            $baseQuery = DB::table('claim_files as cf');
            $typeCol = null;
            $nameCol = "'-'";

            if ($hasUnits && Schema::hasColumn('claim_files', 'unit_id')) {
                $typeCol = Schema::hasColumn('units', 'unit_type')
                    ? 'u.unit_type'
                    : (Schema::hasColumn('units', 'kategori') ? 'u.kategori' : null);
                $nameCol = Schema::hasColumn('units', 'unit_name')
                    ? 'u.unit_name'
                    : (Schema::hasColumn('units', 'name') ? 'u.name' : "'-'");

                $baseQuery->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');
            }

            $countsByCategory['Semua'] = (clone $baseQuery)->count();

            $categoryQuery = (clone $baseQuery);
if ($typeCol !== null && $category !== 'Semua') {
    $typeNormExpr = "LOWER(REPLACE(REPLACE(TRIM({$typeCol}), '-', '_'), ' ', '_'))";
    $targets = match ($category) {
        'Ranap', 'Rawat Inap' => ['ranap', 'rawat_inap', 'rawat_inap_rs'],
        'IGD', 'UGD' => ['igd', 'ugd'],
        default => ['poli', 'rawat_jalan', 'rajal'],
    };
    $categoryQuery->whereIn(DB::raw($typeNormExpr), $targets);
}

            // Rekap kalender per tanggal di bulan aktif (berdasarkan kategori aktif)
            $monthRows = (clone $categoryQuery)
                ->whereBetween('cf.service_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->select('cf.service_date', 'cf.status')
                ->get();

            foreach ($monthRows as $r) {
                $d = (string) $r->service_date;
                if (! isset($calendarVisits[$d])) {
                    $calendarVisits[$d] = ['total' => 0, 'issue' => 0];
                }
                $calendarVisits[$d]['total']++;
                if (in_array($r->status, ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi', 'revision_needed'], true)) {
                    $calendarVisits[$d]['issue']++;
                }
            }

            // Filter daftar & tabel
            $filteredQuery = (clone $categoryQuery);
            if (is_string($selectedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
                $filteredQuery->whereDate('cf.service_date', $selectedDate);
            }
            if (is_string($statusFilter) && $statusFilter !== '') {
                $filteredQuery->where('cf.status', $statusFilter);
            }
            if (is_string($unitFilter) && $unitFilter !== '') {
                $filteredQuery->where('cf.unit_id', (int) $unitFilter);
            }
            if ($search !== '') {
                $filteredQuery->where(function ($q) use ($search) {
                    $q->where('cf.patient_name', 'like', "%{$search}%")
                        ->orWhere('cf.no_rm', 'like', "%{$search}%")
                        ->orWhere('cf.no_sep', 'like', "%{$search}%");
                });
            }

            $selectCols = ['cf.*', DB::raw($nameCol . ' as unit_name')];
            if (Schema::hasTable('claim_file_checklists')) {
                $filteredQuery->leftJoin('claim_file_checklists as cfc', 'cfc.claim_files_id', '=', 'cf.claim_files_id')
                    ->select([
                        'cf.claim_files_id',
                        'cf.unit_id',
                        'cf.visit_id',
                        'cf.no_rm',
                        'cf.patient_name',
                        'cf.no_sep',
                        'cf.service_date',
                        'cf.status',
                        'cf.general_note',
                        DB::raw($nameCol . ' as unit_name'),
                        DB::raw('COUNT(cfc.checklist_item_id) as checklist_total'),
                        DB::raw('SUM(CASE WHEN cfc.is_checked = 1 THEN 1 ELSE 0 END) as checklist_done'),
                    ])
                    ->groupBy(
                        'cf.claim_files_id',
                        'cf.unit_id',
                        'cf.visit_id',
                        'cf.no_rm',
                        'cf.patient_name',
                        'cf.no_sep',
                        'cf.service_date',
                        'cf.status',
                        'cf.general_note',
                        DB::raw($nameCol)
                    );
            } else {
                $filteredQuery->select($selectCols);
            }

            $claims = $filteredQuery
                ->orderByDesc('cf.service_date')
                ->orderByDesc('cf.claim_files_id')
                ->limit(100)
                ->get();
        }

        // Susun grid kalender (awal minggu Minggu)
        $gridStart = (clone $monthStart)->startOfWeek(Carbon::SUNDAY);
        $gridEnd = (clone $monthEnd)->endOfWeek(Carbon::SATURDAY);
        $calendarDays = [];
        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $info = $calendarVisits[$dateStr] ?? ['total' => 0, 'issue' => 0];
            $calendarDays[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $monthStart->month,
                'total' => $info['total'],
                'issue' => $info['issue'],
            ];
        }

        return view('dashboards.super-admin-unit', [
            'role' => $this->currentRole(),
            'category' => $category,
            'sidebarCounts' => $sidebarCounts,
            'countsByCategory' => $countsByCategory,
            'monthParam' => $monthStart->format('Y-m'),
            'monthLabel' => $monthLabel,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
            'selectedDate' => $selectedDate,
            'statusFilter' => $statusFilter,
            'unitFilter' => $unitFilter,
            'search' => $search,
            'unitOptions' => $unitOptions,
            'calendarDays' => $calendarDays,
            'claims' => $claims,
        ]);
    }

    private function currentRole(): string
    {
        $user = auth()->user();
        $role = $user?->role_name ?? $user?->role;
        return $role instanceof \BackedEnum ? (string) $role->value : (string) ($role ?? 'super_admin');
    }

    public function laporan()
    {
        $sidebarCounts = $this->sidebarCounts();
        $checklists = Schema::hasTable('master_checklists')
            ? DB::table('master_checklists')->orderBy('unit_type')->orderBy('document_name')->get()
            : collect();

        return view('dashboards.super-admin-laporan', [
            'role' => $this->currentRole(),
            'sidebarCounts' => $sidebarCounts,
            'checklists' => $checklists,
        ]);
    }

    public function berkas()
    {
        $sidebarCounts = $this->sidebarCounts();
        $checklists = Schema::hasTable('master_checklists')
            ? DB::table('master_checklists')->orderBy('unit_type')->orderBy('document_name')->get()
            : collect();

        return view('dashboards.super-admin-berkas', [
            'role' => $this->currentRole(),
            'sidebarCounts' => $sidebarCounts,
            'checklists' => $checklists,
        ]);
    }

    public function akun()
    {
        $sidebarCounts = $this->sidebarCounts();
        $users = Schema::hasTable('users')
            ? DB::table('users')->orderByDesc('user_id')->limit(50)->get()
            : collect();

        return view('dashboards.super-admin-akun', [
            'role' => 'super_admin',
            'sidebarCounts' => $sidebarCounts,
            'users' => $users,
        ]);
    }

    public function casemix()
    {
        $sidebarCounts = $this->sidebarCounts();
        $deadline = Carbon::now('Asia/Jakarta')->setTime(16, 0, 0);
        $deadlineIso = $deadline->toIso8601String();
        $deadlineLabel = $deadline->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

        $summary = [
            'total_pasien' => 0,
            'poli' => $sidebarCounts['poli'],
            'ranap' => $sidebarCounts['ranap'],
            'igd' => $sidebarCounts['igd'],
            'terkumpul' => 0,
            'belum_lengkap' => 0,
            'belum_diserahkan' => 0,
        ];

        $activities = [];
        $feedbacks = [];

        if (Schema::hasTable('claim_files')) {
            $summary['total_pasien'] = DB::table('claim_files')->count();
            $summary['terkumpul'] = DB::table('claim_files')
                ->whereIn('status', ['Terkumpul', 'Terverifikasi'])
                ->count();
            $summary['belum_lengkap'] = DB::table('claim_files')
                ->whereIn('status', ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'])
                ->count();
            $summary['belum_diserahkan'] = DB::table('claim_files')
                ->where('status', 'Siap Kumpul')
                ->count();

            $hasUnits = Schema::hasTable('units');
            $unitNameExpr = $hasUnits && Schema::hasColumn('units', 'unit_name')
                ? 'u.unit_name'
                : ($hasUnits && Schema::hasColumn('units', 'name') ? 'u.name' : DB::raw("'-'"));

            $baseJoin = DB::table('claim_files as cf');
            if ($hasUnits) {
                $baseJoin->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');
            }

            
    $routeUrl = Route::has('casemix.unit.index')
    ? route('casemix.unit.index')
    : (Route::has('super-admin.unit.index') ? route('super-admin.unit.index') : '#');

            $activities = (clone $baseJoin)
                ->select([
                    'cf.claim_files_id',
                    'cf.patient_name',
                    'cf.no_rm',
                    'cf.service_date',
                    'cf.status',
                    'cf.updated_at',
                    DB::raw($unitNameExpr . ' as unit_name'),
                ])
                ->orderByDesc('cf.updated_at')
                ->orderByDesc('cf.claim_files_id')
                ->limit(5)
                ->get()
                ->map(function ($row) use ($routeUrl) {
                    $unit = $row->unit_name ?? '-';
                    $nama = $row->patient_name ?? '-';
                    $rm = $row->no_rm ?? '-';
                    $tanggal = $row->service_date ? substr((string) $row->service_date, 0, 10) : '-';
                    $status = $row->status ?? 'Belum Lengkap';

                    return [
                        'title' => "{$unit} — {$nama} ({$status})",
                        'time' => "RM {$rm} • {$tanggal}",
                        'unit' => $unit,
                        'nama' => $nama,
                        'rm' => $rm,
                        'tanggal' => $tanggal,
                        'status' => $status,
                        'url' => $routeUrl,
                    ];
                })
                ->toArray();

            $feedbacks = (clone $baseJoin)
                ->whereIn('cf.status', ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'])
                ->select([
                    'cf.claim_files_id',
                    'cf.patient_name',
                    'cf.no_rm',
                    'cf.service_date',
                    'cf.status',
                    'cf.general_note',
                    DB::raw($unitNameExpr . ' as unit_name'),
                ])
                ->orderByDesc('cf.updated_at')
                ->orderByDesc('cf.claim_files_id')
                ->limit(10)
                ->get()
                ->map(function ($row) use ($routeUrl) {
                    $status = $row->status ?? 'Perlu Revisi';
                    $pesan = $row->general_note
                        ?? ($status === 'Menunggu SEP'
                            ? 'Nomor SEP belum diisi.'
                            : 'Masih terdapat dokumen yang perlu dilengkapi.');

                    return [
                        'nama' => $row->patient_name ?? '-',
                        'rm' => $row->no_rm ?? '-',
                        'unit' => $row->unit_name ?? '-',
                        'status' => $status,
                        'tanggal' => $row->service_date ? substr((string) $row->service_date, 0, 10) : '-',
                        'pesan' => $pesan,
                        'url' => $routeUrl,
                    ];
                })
                ->toArray();
        }

        // Samakan dengan view dashboard utama agar admin_casemix tidak butuh stats-casemix
        return view('dashboards.super-admin', [
            'role' => 'admin_casemix',
            'sidebarCounts' => $sidebarCounts,
            'summary' => $summary,
            'activities' => $activities,
            'feedbacks' => $feedbacks,
            'deadlineAt' => $deadlineIso,
            'deadlineLabel' => $deadlineLabel,
        ]);
    }


    public function unit(Request $request)
    {
        $user = $request->user();
        $unitClaims = collect();
        $summary = [
            'total_pasien' => 0,
            'terkumpul' => 0,
            'belum_lengkap' => 0,
            'belum_diserahkan' => 0,
        ];

        if (Schema::hasTable('claim_files')) {
            $query = DB::table('claim_files');

            if (isset($user->unit_id)) {
                $query->where('unit_id', $user->unit_id);
            }

            $unitClaims = (clone $query)
                ->orderByDesc('service_date')
                ->orderByDesc('claim_files_id')
                ->limit(100)
                ->get();

            $summary['total_pasien'] = (clone $query)->count();
            $summary['terkumpul'] = (clone $query)->whereIn('status', ['Terkumpul', 'Terverifikasi'])->count();
            $summary['belum_lengkap'] = (clone $query)->whereIn('status', ['Menunggu SEP', 'Belum Lengkap', 'Perlu Revisi'])->count();
            $summary['belum_diserahkan'] = (clone $query)->where('status', 'Siap Kumpul')->count();
        }

        return view('dashboards.unit', [
            'role' => 'admin_unit',
            'sidebarCounts' => $this->sidebarCounts(),
            'summary' => $summary,
            'unitClaims' => $unitClaims,
            'activities' => [],
            'feedbacks' => [],
        ]);
    }
}
