<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with(['user.unit', 'claimFile.unit'])
            ->latest('created_at');

        // Filter tanggal
        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        // Filter aksi
        if ($request->filled('aksi') && $request->aksi !== 'Semua aksi') {
            $query->where('action', $request->aksi);
        }

        // Filter user id / username
        if ($request->filled('user_id')) {
            $keyword = $request->user_id;
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('user_id', $keyword);
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('dashboards.audit-log', compact('logs', 'actions'));
    }
}
