<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use App\Support\ClaimStatus;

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
        $cfStatusNormExpr = "LOWER(REPLACE(REPLACE(TRIM(cf.status), '-', '_'), ' ', '_'))";
        $unverifiedStatuses = ['terverifikasi', 'verified'];

        $counts['unit_issue'] = DB::table('claim_files')
            ->whereNotIn(DB::raw($statusNormExpr), $unverifiedStatuses)
            ->count();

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

                    $isRevision = $statusKey === 'perlu_revisi';
                    $isIssue = in_array($statusKey, ['menunggu_sep', 'belum_lengkap', 'perlu_revisi'], true);
                    $dotClass = $isRevision
                        ? 'bg-rose-600 ring-rose-100'
                        : ($isIssue ? 'bg-amber-500 ring-amber-100' : 'bg-simincas-leaf ring-simincas-mist');

                    $itemUrl = ($baseUnitUrl !== '#' && $tanggal !== '')
                        ? route('super-admin.unit.index', ['date' => $tanggal])
                        : $baseUnitUrl;

                    $isVerified = $statusKey === 'terverifikasi';
                    $payload = \App\Support\ClaimStatus::buildModalPayload($row, $unit, $statusKey);

                    return [
                        'claim_files_id' => $row->claim_files_id,
                        'unit' => $unit,
                        'nama' => $nama,
                        'rm' => $rm,
                        'tanggal' => $row->service_date ? substr((string) $row->service_date, 0, 10) : '-',
                        'status' => \App\Support\ClaimStatus::label($statusKey, $row->status ?? null),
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
                if (! isset($calendarVisits[$d])) {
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
                $filteredQuery->select(['cf.*', DB::raw($nameCol . ' as unit_name')]);
            }

            $claims = $filteredQuery
                ->orderByDesc('cf.service_date')
                ->orderByDesc('cf.claim_files_id')
                ->limit(100)
                ->get();
        }

        $claimsByDate = $claims->groupBy(fn($item) => ClaimStatus::formatDate(data_get($item, 'service_date')));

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
            $allVerified = $hasTotal && ! $hasIssue;

            if ($isSelected) {
                $boxClass = 'bg-simincas-forest text-white border-simincas-forest ring-2 ring-simincas-sprout';
                $boxStyle = '';
            } elseif (! $inMonth) {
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

        $claimRows = $claims->map(function ($claim) use ($categoryLabel) {
            $statusKey = ClaimStatus::normalize($claim->status ?? 'belum_lengkap');
            $isVerified = $statusKey === 'terverifikasi';
            $payload = ClaimStatus::buildModalPayload($claim, $categoryLabel, $statusKey);

            return [
                'raw' => $claim,
                'status_key' => $statusKey,
                'is_verified' => $isVerified,
                'badge_label' => ClaimStatus::label($statusKey, $claim->status ?? null),
                'badge_class' => ClaimStatus::badgeClass($isVerified),
                'checklist_done' => (int) ($claim->checklist_done ?? 0),
                'checklist_total' => (int) ($claim->checklist_total ?? 0),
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
