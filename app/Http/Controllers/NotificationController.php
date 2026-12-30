<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = Notification::query()
            ->with(['claimFile.unit'])
            ->where('recipient_id', $user->user_id)
            ->orderBy('is_read')
            ->orderByDesc('created_at')
            ->orderByDesc('notification_id')
            ->limit(20)
            ->get()
            ->map(function (Notification $n) use ($user) {
                $claim = $n->claimFile;
                $url = $this->resolveTargetUrl($user, $claim?->claim_files_id, $claim?->no_rm);

                return [
                    'id' => $n->notification_id,
                    'claim_files_id' => $n->claim_files_id,
                    'alert_type' => $n->alert_type,
                    'alert_label' => $this->alertLabel($n->alert_type),
                    'title' => $n->title,
                    'message' => $n->message,
                    'is_read' => (bool) $n->is_read,
                    'time' => $n->created_at?->timezone('Asia/Jakarta')->diffForHumans() ?? '-',
                    'created_at' => $n->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
                    'url' => $url,
                ];
            })
            ->values();

        $unreadCount = Notification::query()
            ->where('recipient_id', $user->user_id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        $user = $request->user();

        abort_if((int) $notification->recipient_id !== (int) $user->user_id, 403);

        if (! $notification->is_read) {
            $notification->is_read = true;
            $notification->save();
        }

        $unreadCount = Notification::query()
            ->where('recipient_id', $user->user_id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'unread_count' => $unreadCount,
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();

        Notification::query()
            ->where('recipient_id', $user->user_id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
            'unread_count' => 0,
        ]);
    }

    private function alertLabel(?string $alertType): string
    {
        return match (strtolower((string) $alertType)) {
            'submitted' => 'Berkas Masuk',
            'resubmitted' => 'Revisi Masuk',
            'revision_needed', 'perlu_revisi' => 'Perlu Revisi',
            'verified', 'terverifikasi' => 'Terverifikasi',
            default => 'Informasi',
        };
    }

    private function resolveTargetUrl(User $user, ?int $claimId, ?string $noRm): string
    {
        if ($user->hasRole(User::ROLE_ADMIN_UNIT)) {
            if (Route::has('unit.berkas.index')) {
                return route('unit.berkas.index', $claimId ? ['claim' => $claimId] : []);
            }

            return route('unit.dashboard');
        }

        $prefix = $user->hasRole(User::ROLE_ADMIN_CASEMIX) ? 'casemix' : 'super-admin';
        $routeName = "{$prefix}.unit.index";

        if (Route::has($routeName)) {
            $params = array_filter([
                'q' => $noRm ?: null,
            ]);

            return route($routeName, $params);
        }

        return '#';
    }
}
