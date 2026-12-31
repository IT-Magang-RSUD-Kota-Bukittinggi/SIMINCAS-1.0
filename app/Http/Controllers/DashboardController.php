<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use App\Support\ClaimStatus;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;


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

        if (!Schema::hasTable('claim_files')) {
            return $counts;
        }

        $statusNormExpr = "LOWER(REPLACE(REPLACE(TRIM(status), '-', '_'), ' ', '_'))";
        $cfStatusNormExpr = "LOWER(REPLACE(REPLACE(TRIM(cf.status), '-', '_'), ' ', '_'))";
        $unverifiedStatuses = ['terverifikasi', 'verified'];

        $issueQuery = DB::table('claim_files')
            ->whereNotIn(DB::raw($statusNormExpr), $unverifiedStatuses);

        $user = auth()->user();
        if ($user && ($user->role_name ?? '') === 'admin_unit' && isset($user->unit_id)) {
            $issueQuery->where('unit_id', $user->unit_id);
        }

        $counts['unit_issue'] = $issueQuery->count();

        if (Schema::hasTable('units') && Schema::hasColumn('claim_files', 'unit_id')) {
            $typeCol = Schema::hasColumn('units', 'unit_type')
                ? 'u.unit_type'
                : (Schema::hasColumn('units', 'kategori') ? 'u.kategori' : null);

            if ($typeCol !== null) {
                $base = DB::table('claim_files as cf')
                    ->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id')
                    ->whereNotIn(DB::raw($cfStatusNormExpr), $unverifiedStatuses);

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
        $user = $request->user();
        $sidebarCounts = $this->sidebarCounts();

        $deadline = Carbon::now('Asia/Jakarta')->setTime(16, 0, 0);
        $deadlineIso = $deadline->toIso8601String();
        $deadlineLabel = $deadline->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

        $summary = [
            'total_pasien' => 0,
            'poli' => $sidebarCounts['poli'] ?? 0,
            'ranap' => $sidebarCounts['ranap'] ?? 0,
            'igd' => $sidebarCounts['igd'] ?? 0,
            'terkumpul' => 0,
            'belum_lengkap' => 0,
            'belum_diserahkan' => 0,
        ];

        $activities = [];
        $feedbacks = [];

        if (Schema::hasTable('claim_files')) {
            $statusRows = DB::table('claim_files')->pluck('status');

            $summary['total_pasien'] = $statusRows->count();
            foreach ($statusRows as $rawStatus) {
                $key = \App\Support\ClaimStatus::normalize($rawStatus);

                if (in_array($key, ['terkumpul', 'terverifikasi'], true)) {
                    $summary['terkumpul']++;
                } elseif (in_array($key, ['menunggu_sep', 'belum_lengkap', 'perlu_revisi'], true)) {
                    $summary['belum_lengkap']++;
                } elseif ($key === 'siap_kumpul') {
                    $summary['belum_diserahkan']++;
                }
            }

            $hasUnits = Schema::hasTable('units');
            $unitNameExpr = $hasUnits && Schema::hasColumn('units', 'unit_name')
                ? 'u.unit_name'
                : ($hasUnits && Schema::hasColumn('units', 'name') ? 'u.name' : "'-'");

            $hasUpdatedAt = Schema::hasColumn('claim_files', 'updated_at');

            $baseJoin = DB::table('claim_files as cf');
            if ($hasUnits && Schema::hasColumn('claim_files', 'unit_id')) {
                $baseJoin->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');
            }

            $baseUnitUrl = Route::has('super-admin.unit.index') ? route('super-admin.unit.index') : '#';

            $activityQuery = (clone $baseJoin)
                ->select([
                    'cf.claim_files_id',
                    'cf.unit_id',
                    'cf.patient_name',
                    'cf.no_rm',
                    'cf.no_sep',
                    'cf.service_date',
                    'cf.status',
                    'cf.general_note',
                    DB::raw($unitNameExpr . ' as unit_name'),
                ]);

            if ($hasUpdatedAt) {
                $activityQuery->orderByDesc('cf.updated_at');
            }

            $activities = $activityQuery
                ->orderByDesc('cf.claim_files_id')
                ->limit(5)
                ->get()
                ->map(function ($row) use ($baseUnitUrl) {
                    $unit = $row->unit_name ?? '-';
                    $nama = $row->patient_name ?? '-';
                    $rm = $row->no_rm ?? '-';
                    $tanggal = $row->service_date ? substr((string) $row->service_date, 0, 10) : '';
                    $statusKey = \App\Support\ClaimStatus::normalize($row->status ?? 'belum_lengkap');
                    $status = \App\Support\ClaimStatus::label($statusKey, $row->status ?? null);

                    $isVerified = $statusKey === 'terverifikasi';
                    $dotClass = $isVerified
                        ? 'bg-simincas-leaf ring-simincas-mist'
                        : 'bg-rose-600 ring-rose-100';

                    $payload = \App\Support\ClaimStatus::buildModalPayload($row, $unit, $statusKey);

                    return [
                        'claim_files_id' => $row->claim_files_id,
                        'unit' => $unit,
                        'nama' => $nama,
                        'rm' => $rm,
                        'tanggal' => $tanggal !== '' ? $tanggal : '-',
                        'status' => $status,
                        'dot_class' => $dotClass,
                        'is_verified' => $isVerified,
                        'payload_json' => json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
                    ];
                })
                ->toArray();

            $feedbackQuery = (clone $baseJoin)
                ->select([
                    'cf.claim_files_id',
                    'cf.unit_id',
                    'cf.patient_name',
                    'cf.no_rm',
                    'cf.no_sep',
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

            if ($hasUpdatedAt) {
                $feedbackQuery->orderByDesc('cf.updated_at');
            }

            $feedbacks = $feedbackQuery
                ->orderByDesc('cf.claim_files_id')
                ->limit(50)
                ->get()
                ->filter(function ($row) {
                    $key = \App\Support\ClaimStatus::normalize($row->status ?? '');
                    return in_array($key, ['menunggu_sep', 'belum_lengkap', 'perlu_revisi'], true);
                })
                ->take(10)
                ->map(function ($row) use ($baseUnitUrl) {
                    $unit = $row->unit_name ?? '-';
                    $statusKey = \App\Support\ClaimStatus::normalize($row->status ?? 'perlu_revisi');
                    $isVerified = $statusKey === 'terverifikasi';
                    $status = \App\Support\ClaimStatus::label($statusKey, $row->status ?? null);
                    $pesan = $row->feedback_message
                        ?? $row->general_note
                        ?? ($statusKey === 'menunggu_sep'
                            ? 'Nomor SEP belum diisi.'
                            : 'Masih terdapat dokumen yang perlu dilengkapi.');

                    $tanggal = $row->service_date ? substr((string) $row->service_date, 0, 10) : '';
                    $fbUrl = ($baseUnitUrl !== '#' && $tanggal !== '')
                        ? route('super-admin.unit.index', ['date' => $tanggal])
                        : $baseUnitUrl;

                    $rowForPayload = clone $row;
                    $rowForPayload->general_note = $pesan;
                    $payload = \App\Support\ClaimStatus::buildModalPayload($rowForPayload, $unit, $statusKey);

                    return [
                        'nama' => $row->patient_name ?? '-',
                        'rm' => $row->no_rm ?? '-',
                        'unit' => $unit,
                        'status' => $status,
                        'tanggal' => $tanggal !== '' ? $tanggal : '-',
                        'pesan' => $pesan,
                        'url' => $fbUrl,
                        'is_verified' => $isVerified,
                        'payload_json' => json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
                    ];
                })
                ->values()
                ->toArray();
        }

        $summaryCards = [
            [
                'label' => 'Total Pasien',
                'value' => number_format((int) $summary['total_pasien'], 0, ',', '.'),
                'value_class' => 'text-simincas-forest',
                'border_hover' => 'hover:border-simincas-leaf',
                'icon_bg' => 'bg-simincas-mist text-simincas-forest',
                'icon' => 'users',
                'footer' => "Poli: {$summary['poli']} • Ranap: {$summary['ranap']} • IGD: {$summary['igd']}",
                'footer_class' => 'text-simincas-leaf font-semibold',
                'arrow' => false,
            ],
            [
                'label' => 'Total Berkas Terkumpul',
                'value' => number_format((int) $summary['terkumpul'], 0, ',', '.'),
                'value_class' => 'text-simincas-forest',
                'border_hover' => 'hover:border-simincas-leaf',
                'icon_bg' => 'bg-simincas-sprout/40 text-simincas-forest',
                'icon' => 'check',
                'footer' => 'Terverifikasi sistem Casemix',
                'footer_class' => 'text-slate-400 font-medium',
                'arrow' => false,
            ],
            [
                'label' => 'Berkas Belum Lengkap',
                'value' => number_format((int) $summary['belum_lengkap'], 0, ',', '.'),
                'value_class' => 'text-amber-700',
                'border_hover' => 'hover:border-amber-300',
                'icon_bg' => 'bg-amber-50 text-amber-700',
                'icon' => 'warning',
                'footer' => 'Perlu tindak lanjut unit',
                'footer_class' => 'text-amber-700/90 font-semibold',
                'arrow' => true,
            ],
            [
                'label' => 'Berkas Belum Diserahkan',
                'value' => number_format((int) $summary['belum_diserahkan'], 0, ',', '.'),
                'value_class' => 'text-simincas-forest',
                'border_hover' => 'hover:border-simincas-leaf',
                'icon_bg' => 'bg-simincas-leaf/20 text-simincas-forest',
                'icon' => 'clock',
                'footer' => 'Menunggu serah terima rekam medis',
                'footer_class' => 'text-slate-400 font-medium',
                'arrow' => false,
            ],
        ];

        return view('dashboards.super-admin', [
            'role' => 'super_admin',
            'userName' => $user?->name ?? 'Admin',
            'sidebarCounts' => $sidebarCounts,
            'summary' => $summary,
            'summaryCards' => $summaryCards,
            'feedbackItems' => collect($feedbacks),
            'activityItems' => collect($activities),
            'deadlineIso' => $deadlineIso,
            'deadlineLabel' => $deadlineLabel,
        ]);
    }

    public function unitCategory(Request $request)
    {
        $category = $request->route('category', 'Semua');
        $sidebarCounts = $this->sidebarCounts();

        $monthParam = (string) $request->query('month', '');
        $selectedDate = $request->query('date');
        $statusFilter = $request->query('status');
        $unitFilter = $request->query('unit_id');
        $search = trim((string) $request->query('q', ''));

        $monthStart = Carbon::now('Asia/Jakarta')->startOfMonth();
        if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            [$y, $m] = array_map('intval', explode('-', $monthParam));
            if ($m >= 1 && $m <= 12) {
                $monthStart = Carbon::createFromDate($y, $m, 1, 'Asia/Jakarta')->startOfMonth();
            }
        }

        $monthEnd = $monthStart->copy()->endOfMonth();
        $prevMonth = $monthStart->copy()->subMonthsNoOverflow()->format('Y-m');
        $nextMonth = $monthStart->copy()->addMonthsNoOverflow()->format('Y-m');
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

        $categoryLabel = match ($category) {
            'Poli' => 'Poli (Rawat Jalan)',
            'Ranap' => 'Ranap (Rawat Inap)',
            'IGD' => 'IGD',
            default => 'Semua Unit',
        };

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
                $normalizedExpr = "LOWER(TRIM(REPLACE(REPLACE({$typeCol}, '_', ' '), '-', ' ')))";

                $targets = match ($category) {
                    'Ranap' => ['ranap', 'rawat inap', 'rawat inap (ranap)'],
                    'IGD' => ['igd', 'instalasi gawat darurat'],
                    default => ['poli', 'rawat jalan', 'poli rawat jalan'],
                };

                $categoryQuery->whereIn(DB::raw($normalizedExpr), $targets);
            }

            $monthRows = (clone $categoryQuery)
                ->whereBetween('cf.service_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->select('cf.service_date', 'cf.status')
                ->get();

            foreach ($monthRows as $r) {
                $d = ClaimStatus::formatDate($r->service_date);
                if ($d === '') {
                    continue;
                }
                if (!isset($calendarVisits[$d])) {
                    $calendarVisits[$d] = ['total' => 0, 'issue' => 0];
                }
                $calendarVisits[$d]['total']++;
                if (ClaimStatus::normalize($r->status) !== 'terverifikasi') {
                    $calendarVisits[$d]['issue']++;
                }
            }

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
                        'cf.received_at',
                        'cf.submitted_at',
                        'cf.verified_at',
                        DB::raw($typeCol ? "{$typeCol} as unit_type" : "'rawat_jalan' as unit_type"),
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
                        'cf.received_at',
                        'cf.submitted_at',
                        'cf.verified_at',
                        DB::raw($nameCol)
                    );
                if ($typeCol) {
                    $filteredQuery->groupBy(DB::raw($typeCol));
                }
            } else {
                $filteredQuery->select([
                    'cf.*',
                    DB::raw($typeCol ? "{$typeCol} as unit_type" : "'rawat_jalan' as unit_type"),
                    DB::raw($nameCol . ' as unit_name'),
                ]);
            }

            $claims = $filteredQuery
                ->orderByDesc('cf.service_date')
                ->orderByDesc('cf.claim_files_id')
                ->paginate(15)
                ->withQueryString();
        }

        $claimsByDate = $claims->getCollection()->groupBy(
            fn($item) => ClaimStatus::formatDate(data_get($item, 'service_date'))
        );

        $gridStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SATURDAY);
        $calendarDays = [];

        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $info = $calendarVisits[$dateStr] ?? ['total' => 0, 'issue' => 0];
            $dayClaims = $claimsByDate->get($dateStr, collect());
            $fallbackTotal = $dayClaims->count();
            $fallbackIssue = $dayClaims->filter(
                fn($item) => ClaimStatus::normalize(data_get($item, 'status')) !== 'terverifikasi'
            )->count();

            $total = max((int) $info['total'], $fallbackTotal);
            $issueCount = (int) $info['issue'];
            if ($issueCount === 0 && $fallbackIssue > 0) {
                $issueCount = $fallbackIssue;
            }

            $isSelected = ($selectedDate ?? '') === $dateStr;
            $inMonth = $cursor->month === $monthStart->month;
            $hasTotal = $total > 0;
            $hasIssue = $issueCount > 0;
            $allVerified = $hasTotal && !$hasIssue;

            if ($isSelected) {
                $boxClass = 'bg-simincas-forest text-white border-simincas-forest ring-2 ring-simincas-sprout';
                $boxStyle = '';
            } elseif (!$inMonth) {
                $boxClass = 'bg-slate-50/70 border-slate-100 text-slate-300';
                $boxStyle = '';
            } elseif ($hasIssue) {
                $boxClass = 'bg-rose-100 text-rose-950 border-rose-300 hover:bg-rose-200/80 hover:border-rose-400';
                $boxStyle = 'background-color:#ffe4e6;border-color:#fda4af;color:#881337;';
            } elseif ($allVerified) {
                $boxClass = 'bg-emerald-100 text-emerald-950 border-emerald-300 hover:bg-emerald-200/80 hover:border-emerald-400';
                $boxStyle = 'background-color:#d1fae5;border-color:#6ee7b7;color:#064e3b;';
            } else {
                $boxClass = 'bg-white text-slate-700 border-simincas-mist/80 hover:border-simincas-leaf';
                $boxStyle = '';
            }


            $calendarDays[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'in_month' => $inMonth,
                'total' => $total,
                'issue' => $issueCount,
                'has_total' => $hasTotal,
                'has_issue' => $hasIssue,
                'is_selected' => $isSelected,
                'box_class' => $boxClass,
                'box_style' => $boxStyle,
                'text_class' => $isSelected ? 'text-simincas-mist' : ($hasIssue ? 'text-rose-900' : 'text-emerald-900'),
                'url' => $request->fullUrlWithQuery([
                    'month' => $monthStart->format('Y-m'),
                    'date' => $isSelected ? null : $dateStr,
                ]),
            ];
        }

        $tabUnverified = [
            'Semua' => 0,
            'Poli'  => 0,
            'IGD'   => 0,
            'Ranap' => 0,
        ];

        if ($hasClaimFiles) {
            $tabQuery = DB::table('claim_files as cf');
            if ($hasUnits && Schema::hasColumn('claim_files', 'unit_id')) {
                $tabQuery->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');
            }

            if (is_string($selectedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
                $tabQuery->whereDate('cf.service_date', $selectedDate);
            } elseif (Schema::hasColumn('claim_files', 'service_date')) {
                $tabQuery->whereBetween('cf.service_date', [$monthStart->toDateString(), $monthEnd->toDateString()]);
            }

            $tabRows = $tabQuery->select([
                'cf.status',
                $typeCol ? DB::raw($typeCol . ' as unit_type') : DB::raw("'' as unit_type"),
            ])->get();

            foreach ($tabRows as $r) {
                if (ClaimStatus::normalize($r->status) === 'terverifikasi') {
                    continue;
                }

                $tabUnverified['Semua']++;

                $t = strtolower(str_replace(['_', '-'], ' ', trim((string) ($r->unit_type ?? ''))));
                if (in_array($t, ['ranap', 'rawat inap', 'rawat inap (ranap)'], true)) {
                    $tabUnverified['Ranap']++;
                } elseif (in_array($t, ['igd', 'instalasi gawat darurat'], true)) {
                    $tabUnverified['IGD']++;
                } else {
                    $tabUnverified['Poli']++;
                }
            }
        }


        $userRoleRaw = $request->user()?->role_name ?? $request->user()?->role;
        $userRoleVal = strtolower(trim((string) ($userRoleRaw instanceof \BackedEnum ? $userRoleRaw->value : $userRoleRaw)));
        $isCasemixUser = in_array($userRoleVal, ['admin_casemix', 'casemix'], true)
            || $request->is('casemix/*')
            || $request->routeIs('casemix.*');
        $tabPrefix = $isCasemixUser ? 'casemix' : 'super-admin';

        $tabDefs = [
            ['key' => 'Semua', 'label' => 'Semua Unit', 'suffix' => 'unit.index', 'count' => $tabUnverified['Semua']],
            ['key' => 'Poli',  'label' => 'Poli',       'suffix' => 'unit.poli',  'count' => $tabUnverified['Poli']],
            ['key' => 'IGD',   'label' => 'IGD',        'suffix' => 'unit.igd',   'count' => $tabUnverified['IGD']],
            ['key' => 'Ranap', 'label' => 'Rawat Inap', 'suffix' => 'unit.ranap', 'count' => $tabUnverified['Ranap']],
        ];

        $tabs = array_map(function (array $tab) use ($category, $tabPrefix) {
            $primaryRoute = "{$tabPrefix}.{$tab['suffix']}";
            $fallbackRoute = "super-admin.{$tab['suffix']}";
            $routeName = Route::has($primaryRoute)
                ? $primaryRoute
                : (Route::has($fallbackRoute) ? $fallbackRoute : null);

            return [
                'key' => $tab['key'],
                'label' => $tab['label'],
                'count' => $tab['count'],
                'active' => $category === $tab['key'],
                'href' => $routeName ? route($routeName) : '#',
            ];
        }, $tabDefs);

        // Muat item checklist riil & master wajib agar modal Pemeriksaan / Rincian sinkron dengan DB
        $claimIds = $claims->pluck('claim_files_id')->filter()->all();
        $checklistsByClaim = collect();
        if (! empty($claimIds) && Schema::hasTable('claim_file_checklists')) {
            $checklistsByClaim = DB::table('claim_file_checklists')
                ->whereIn('claim_files_id', $claimIds)
                ->orderBy('checklist_item_id')
                ->get()
                ->groupBy('claim_files_id');
        }

        $masterMandatoryByType = collect();
        if (Schema::hasTable('master_checklists')) {
            $masterMandatoryByType = DB::table('master_checklists')
                ->where('is_active', true)
                ->where('is_mandatory', true)
                ->orderBy('checklist_id')
                ->get()
                ->groupBy('unit_type');
        }

        $verifyRouteName = Route::has("{$tabPrefix}.unit.verify")
            ? "{$tabPrefix}.unit.verify"
            : (Route::has('super-admin.unit.verify') ? 'super-admin.unit.verify' : null);

        $claimRows = $claims->map(function ($claim) use ($categoryLabel, $checklistsByClaim, $masterMandatoryByType, $verifyRouteName) {
            $statusKey = ClaimStatus::normalize($claim->status ?? 'belum_lengkap');
            $isVerified = $statusKey === 'terverifikasi';

            $unitType = (string) ($claim->unit_type ?? 'rawat_jalan');
            $existingItems = $checklistsByClaim->get($claim->claim_files_id, collect());
            $existingByMaster = $existingItems->whereNotNull('checklist_id')->keyBy('checklist_id');

            $mandatoryDocs = $masterMandatoryByType->get($unitType, collect())
                ->merge($masterMandatoryByType->get('all', collect()));

            $modalItems = [];
            $seenMasterIds = [];

            foreach ($mandatoryDocs as $doc) {
                $seenMasterIds[] = $doc->checklist_id;
                $existing = $existingByMaster->get($doc->checklist_id);
                $modalItems[] = [
                    'checklist_item_id' => $existing?->checklist_item_id,
                    'checklist_id' => $doc->checklist_id,
                    'name' => $existing?->document_name ?? $doc->document_name,
                    'checked' => (bool) ($existing?->is_checked ?? false),
                    'note' => (string) ($existing?->missing_reason ?? ''),
                ];
            }

            foreach ($existingItems as $item) {
                if ($item->checklist_id && in_array($item->checklist_id, $seenMasterIds, true)) {
                    continue;
                }
                $modalItems[] = [
                    'checklist_item_id' => $item->checklist_item_id,
                    'checklist_id' => $item->checklist_id,
                    'name' => $item->document_name,
                    'checked' => (bool) $item->is_checked,
                    'note' => (string) ($item->missing_reason ?? ''),
                ];
            }

            $receivedAt = $claim->received_at ?? null;
            $receivedLabel = $receivedAt
                ? 'Diterima pada ' . Carbon::parse($receivedAt)->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                : 'Belum dicatat penerimaannya';

            $actionUrl = $verifyRouteName ? route($verifyRouteName, $claim->claim_files_id) : '#';

            $payload = ClaimStatus::buildModalPayload(
                $claim,
                $categoryLabel,
                $statusKey,
                $modalItems,
                $actionUrl,
                $receivedLabel,
                $receivedAt !== null
            );

            $done = collect($modalItems)->where('checked', true)->count();
            $total = count($modalItems);
            $payload['checklist_done'] = $done;
            $payload['checklist_total'] = $total;

            return [
                'raw' => $claim,
                'status_key' => $statusKey,
                'is_verified' => $isVerified,
                'badge_label' => ClaimStatus::label($statusKey, $claim->status ?? null),
                'badge_class' => ClaimStatus::badgeClass($isVerified),
                'checklist_done' => $done,
                'checklist_total' => $total,
                'payload_json' => json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
            ];
        })->values();

        return view('dashboards.super-admin-unit', [
            'role' => $isCasemixUser ? 'admin_casemix' : 'super_admin',
            'category' => $category,
            'categoryLabel' => $categoryLabel,
            'sidebarCounts' => $sidebarCounts,
            'countsByCategory' => $countsByCategory,
            'tabs' => $tabs,
            'monthParam' => $monthStart->format('Y-m'),
            'monthLabel' => $monthLabel,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
            'selectedDate' => $selectedDate,
            'statusFilter' => $statusFilter,
            'currentStatusFilter' => ClaimStatus::normalize($statusFilter ?? ''),
            'statusOptions' => ClaimStatus::LABELS,
            'unitFilter' => $unitFilter,
            'search' => $search,
            'unitOptions' => $unitOptions,
            'calendarDays' => $calendarDays,
            'claims' => $claims,
            'claimRows' => $claimRows,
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

    public function akun(Request $request): View
    {
        $sidebarCounts = $this->sidebarCounts();

        $unitTypeFilter = trim((string) $request->query('unit_type', ''));
        $search = trim((string) $request->query('q', ''));

        $allUsersForTypes = User::query()
            ->with('unit')
            ->get();

        $unitTypes = $allUsersForTypes
            ->map(function ($u) {
                $t = trim((string) ($u->unit?->unit_type ?? ''));
                return $t !== '' ? $t : '__no_unit__';
            })
            ->unique()
            ->sort()
            ->values();

        $users = User::query()
            ->with('unit')
            ->when($unitTypeFilter !== '', function ($q) use ($unitTypeFilter) {
                if ($unitTypeFilter === '__no_unit__') {
                    $q->where(function ($sub) {
                        $sub->whereNull('unit_id')
                            ->orWhereHas('unit', fn ($u) => $u->whereNull('unit_type')->orWhere('unit_type', ''));
                    });
                } else {
                    $q->whereHas('unit', fn ($u) => $u->where('unit_type', $unitTypeFilter));
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('user_id')
            ->get();

        $units = Unit::query()
            ->orderBy('unit_type')
            ->orderBy('unit_name')
            ->get();

        return view('dashboards.super-admin-akun', [
            'role' => 'super_admin',
            'sidebarCounts' => $sidebarCounts,
            'users' => $users,
            'units' => $units,
            'unitTypes' => $unitTypes,
            'unitTypeFilter' => $unitTypeFilter,
            'search' => $search,
        ]);
    }

    public function akunStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role_name' => ['required', Rule::in(User::ROLES)],
            'unit_id' => ['nullable', 'integer', 'exists:units,unit_id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['role_name'] === User::ROLE_ADMIN_UNIT && empty($validated['unit_id'])) {
            return back()
                ->withInput()
                ->withErrors(['unit_id' => 'Admin Unit wajib memilih unit.']);
        }

        User::create([
            'full_name' => $validated['full_name'],
            'username' => $validated['username'],
            'password_hash' => Hash::make($validated['password']),
            'role_name' => $validated['role_name'],
            'unit_id' => $validated['role_name'] === User::ROLE_ADMIN_UNIT ? $validated['unit_id'] : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Akun berhasil ditambahkan.');
    }

    public function akunUpdate(Request $request, User $user): RedirectResponse
    {
        $isSelf = (int) auth()->id() === (int) $user->user_id;
        $editableRoles = [User::ROLE_ADMIN_CASEMIX, User::ROLE_ADMIN_UNIT];

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->user_id, 'user_id'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role_name' => [
                $isSelf ? 'nullable' : 'required',
                Rule::in($editableRoles),
            ],
            'unit_id' => ['nullable', 'integer', 'exists:units,unit_id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Super admin sendiri tidak dapat mengubah rolenya
        $finalRoleName = $isSelf ? $user->role_name : $validated['role_name'];

        if ($finalRoleName === User::ROLE_ADMIN_UNIT && empty($validated['unit_id'])) {
            return back()
                ->withInput()
                ->withErrors(['unit_id' => 'Admin Unit wajib memilih unit.']);
        }

        $data = [
            'full_name' => $validated['full_name'],
            'username' => $validated['username'],
            'role_name' => $finalRoleName,
            'unit_id' => $finalRoleName === User::ROLE_ADMIN_UNIT ? $validated['unit_id'] : null,
            'is_active' => $isSelf ? true : $request->boolean('is_active', false),
        ];

        if (! empty($validated['password'])) {
            $data['password_hash'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('status', 'Akun berhasil diperbarui.');
    }

    public function akunToggle(User $user): RedirectResponse
    {
        if ((int) auth()->id() === (int) $user->user_id) {
            return back()->withErrors(['account' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return back()->with('status', $user->is_active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }

    public function akunDestroy(User $user): RedirectResponse
    {
        if ((int) auth()->id() === (int) $user->user_id) {
            return back()->withErrors(['account' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->role_name === User::ROLE_SUPER_ADMIN) {
            $superAdminCount = User::where('role_name', User::ROLE_SUPER_ADMIN)->count();
            if ($superAdminCount <= 1) {
                return back()->withErrors(['account' => 'Minimal harus tersisa satu akun Super Admin.']);
            }
        }

        $user->delete();

        return back()->with('status', 'Akun berhasil dihapus.');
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
                ->whereIn('status', ['terkumpul', 'terverifikasi'])
                ->count();
            $summary['belum_lengkap'] = DB::table('claim_files')
                ->whereIn('status', ['menunggu_sep', 'belum_lengkap', 'perlu_revisi'])
                ->count();
            $summary['belum_diserahkan'] = DB::table('claim_files')
                ->where('status', 'belum_lengkap')
                ->count();

            $hasUnits = Schema::hasTable('units');
            $unitNameExpr = $hasUnits && Schema::hasColumn('units', 'unit_name')
                ? 'u.unit_name'
                : ($hasUnits && Schema::hasColumn('units', 'name') ? 'u.name' : DB::raw("'-'"));

            $baseJoin = DB::table('claim_files as cf');
            if ($hasUnits) {
                $baseJoin->leftJoin('units as u', 'u.unit_id', '=', 'cf.unit_id');
            }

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
                ->map(function ($row) {
                    $unit = $row->unit_name ?? '-';
                    $nama = $row->patient_name ?? '-';
                    $rm = $row->no_rm ?? '-';
                    $tanggal = $row->service_date ? substr((string) $row->service_date, 0, 10) : '-';
                    $statusKey = ClaimStatus::normalize($row->status ?? 'belum_lengkap');
                    $status = ClaimStatus::label($statusKey, $row->status ?? null);
                    $url = Route::has('casemix.unit.index')
                        ? route('casemix.unit.index', ['q' => $rm !== '-' ? $rm : null])
                        : (Route::has('super-admin.unit.index') ? route('super-admin.unit.index', ['q' => $rm !== '-' ? $rm : null]) : '#');

                    return [
                        'title' => "{$unit} — {$nama} ({$status})",
                        'time' => "RM {$rm} • {$tanggal}",
                        'unit' => $unit,
                        'nama' => $nama,
                        'rm' => $rm,
                        'tanggal' => $tanggal,
                        'status' => $status,
                        'status_key' => $statusKey,
                        'url' => $url,
                    ];
                })
                ->toArray();

            $casemixFeedbackQuery = (clone $baseJoin)
                ->whereIn('cf.status', ['menunggu_sep', 'belum_lengkap', 'perlu_revisi'])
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

                $casemixFeedbackQuery
                    ->leftJoinSub($latestFeedbackSub, 'lfb', 'lfb.claim_files_id', '=', 'cf.claim_files_id')
                    ->addSelect('lfb.message as feedback_message');
            }

            $feedbacks = $casemixFeedbackQuery
                ->orderByDesc('cf.updated_at')
                ->orderByDesc('cf.claim_files_id')
                ->limit(10)
                ->get()
                ->map(function ($row) {
                    $statusKey = ClaimStatus::normalize($row->status ?? 'perlu_revisi');
                    $status = ClaimStatus::label($statusKey, $row->status ?? null);
                    $rm = $row->no_rm ?? '-';
                    $pesan = $row->feedback_message
                        ?? $row->general_note
                        ?? ($statusKey === 'menunggu_sep'
                            ? 'Nomor SEP belum diisi.'
                            : 'Masih terdapat dokumen yang perlu dilengkapi.');
                    $url = Route::has('casemix.unit.index')
                        ? route('casemix.unit.index', ['q' => $rm !== '-' ? $rm : null])
                        : (Route::has('super-admin.unit.index') ? route('super-admin.unit.index', ['q' => $rm !== '-' ? $rm : null]) : '#');

                    return [
                        'nama' => $row->patient_name ?? '-',
                        'rm' => $rm,
                        'unit' => $row->unit_name ?? '-',
                        'status' => $status,
                        'status_key' => $statusKey,
                        'tanggal' => $row->service_date ? substr((string) $row->service_date, 0, 10) : '-',
                        'pesan' => $pesan,
                        'url' => $url,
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
        $feedbacks = [];
        $summary = [
            'total_pasien' => 0,
            'terkumpul' => 0,
            'belum_lengkap' => 0,
            'belum_diserahkan' => 0,
        ];

        if (Schema::hasTable('claim_files')) {
            $query = DB::table('claim_files as cf');

            if (isset($user->unit_id)) {
                $query->where('cf.unit_id', $user->unit_id);
            }

            $unitClaims = (clone $query)
                ->orderByDesc('cf.service_date')
                ->orderByDesc('cf.claim_files_id')
                ->limit(100)
                ->get()
                ->map(function ($row) {
                    $statusKey = ClaimStatus::normalize($row->status ?? 'belum_lengkap');
                    $row->status_key = $statusKey;
                    $row->status_label = ClaimStatus::label($statusKey, $row->status ?? null);
                    return $row;
                });

            $summary['total_pasien'] = (clone $query)->count();
            $summary['terkumpul'] = (clone $query)->whereIn('cf.status', ['terkumpul', 'terverifikasi'])->count();
            $summary['belum_lengkap'] = (clone $query)->whereIn('cf.status', ['menunggu_sep', 'belum_lengkap', 'perlu_revisi'])->count();
            $summary['belum_diserahkan'] = (clone $query)->where('cf.status', 'belum_lengkap')->count();

            $fbQuery = (clone $query)
                ->whereIn('cf.status', ['perlu_revisi', 'menunggu_sep', 'belum_lengkap'])
                ->select([
                    'cf.claim_files_id',
                    'cf.patient_name',
                    'cf.no_rm',
                    'cf.service_date',
                    'cf.status',
                    'cf.general_note',
                ]);

            if (Schema::hasTable('claim_feedbacks')) {
                $latestFeedbackSub = DB::table('claim_feedbacks as fb1')
                    ->select('fb1.claim_files_id', 'fb1.message')
                    ->whereRaw('fb1.feedback_id = (
                        SELECT MAX(fb2.feedback_id)
                        FROM claim_feedbacks fb2
                        WHERE fb2.claim_files_id = fb1.claim_files_id
                    )');

                $fbQuery
                    ->leftJoinSub($latestFeedbackSub, 'lfb', 'lfb.claim_files_id', '=', 'cf.claim_files_id')
                    ->addSelect('lfb.message as feedback_message');
            }

            $feedbacks = $fbQuery
                ->orderByRaw("CASE WHEN cf.status = 'perlu_revisi' THEN 0 ELSE 1 END")
                ->orderByDesc('cf.updated_at')
                ->orderByDesc('cf.claim_files_id')
                ->limit(10)
                ->get()
                ->map(function ($row) {
                    $statusKey = ClaimStatus::normalize($row->status ?? 'belum_lengkap');
                    $statusLabel = ClaimStatus::label($statusKey, $row->status ?? null);
                    $pesan = $row->feedback_message
                        ?? $row->general_note
                        ?? ($statusKey === 'menunggu_sep'
                            ? 'Nomor SEP wajib diisi sebelum berkas dapat dikumpulkan.'
                            : 'Mohon lengkapi dokumen checklist sebelum dikumpulkan ke Casemix.');

                    return [
                        'id' => $row->claim_files_id,
                        'nama' => $row->patient_name ?? '-',
                        'rm' => $row->no_rm ?? '-',
                        'status' => $statusLabel,
                        'status_key' => $statusKey,
                        'tanggal' => $row->service_date ? substr((string) $row->service_date, 0, 10) : '-',
                        'pesan' => $pesan,
                        'url' => Route::has('unit.berkas.index')
                            ? route('unit.berkas.index', ['claim' => $row->claim_files_id])
                            : '#',
                    ];
                })
                ->toArray();
        }

        return view('dashboards.unit', [
            'role' => 'admin_unit',
            'sidebarCounts' => $this->sidebarCounts(),
            'summary' => $summary,
            'unitClaims' => $unitClaims,
            'activities' => [],
            'feedbacks' => $feedbacks,
        ]);
    }
}
