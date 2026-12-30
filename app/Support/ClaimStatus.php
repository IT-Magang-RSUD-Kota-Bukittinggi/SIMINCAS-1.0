<?php

namespace App\Support;

use BackedEnum;
use Carbon\CarbonInterface;

class ClaimStatus
{
    public const LABELS = [
        'menunggu_sep' => 'Menunggu SEP',
        'belum_lengkap' => 'Belum Lengkap',
        'terkumpul' => 'Terkumpul',
        'perlu_revisi' => 'Perlu Revisi',
        'terverifikasi' => 'Terverifikasi',
    ];

    public static function normalize(mixed $value): string
    {
        $raw = $value instanceof BackedEnum ? $value->value : (string) ($value ?? '');
        $key = strtolower(str_replace([' ', '-'], '_', trim($raw)));

        return match ($key) {
            'waiting_sep', 'menunggu_sep' => 'menunggu_sep',
            'incomplete', 'belum_lengkap' => 'belum_lengkap',
            'submitted', 'collected', 'terkumpul' => 'terkumpul',
            'revision_needed', 'perlu_revisi' => 'perlu_revisi',
            'verified', 'terverifikasi' => 'terverifikasi',
            default => $key !== '' ? $key : 'belum_lengkap',
        };
    }

    public static function label(string $statusKey, ?string $rawFallback = null): string
    {
        return self::LABELS[$statusKey] ?? ($rawFallback ?: '-');
    }

    public static function badgeClass(bool $isVerified): string
    {
        return $isVerified
            ? 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300'
            : 'bg-rose-100 text-rose-800 ring-1 ring-rose-300';
    }

    public static function formatDate(mixed $date): string
    {
        if ($date instanceof CarbonInterface) {
            return $date->format('Y-m-d');
        }

        return substr((string) $date, 0, 10);
    }

    public static function buildModalPayload(object $claim, string $categoryLabel, string $statusKey): array
    {
        $done = (int) ($claim->checklist_done ?? 0);
        $totalChk = (int) ($claim->checklist_total ?? 0);

        return [
            'claim_files_id' => $claim->claim_files_id ?? null,
            'patient_name' => $claim->patient_name ?? '-',
            'no_rm' => $claim->no_rm ?? '-',
            'no_sep' => $claim->no_sep ?? '',
            'unit_name' => $claim->unit_name ?? $categoryLabel,
            'service_date' => $claim->service_date ?? '-',
            'status' => $statusKey,
            'general_note' => $claim->general_note ?? '',
            'checklist_done' => $done,
            'checklist_total' => $totalChk,
            'mark_received' => false,
            'received_label' => 'Belum dicatat penerimaannya',
            'action_url' => '#',
            'checklist_items' => [
                ['name' => 'SEP', 'checked' => ! empty($claim->no_sep), 'note' => ''],
                ['name' => 'SBBK', 'checked' => false, 'note' => ''],
                ['name' => 'Resume / Asesmen Medis', 'checked' => false, 'note' => ''],
                ['name' => 'Hasil Penunjang', 'checked' => false, 'note' => ''],
            ],
        ];
    }
}
