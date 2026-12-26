<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * FR-AUD-03 & FR-AUD-04: Halaman riwayat audit log (baca saja untuk bendahara & pembaca).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = is_numeric($request->query('user_id')) && (int) $request->query('user_id') > 0
            ? (int) $request->query('user_id')
            : null;
        $entityType = trim((string) $request->query('entity_type', ''));
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = AuditLog::query()
            ->with('user:id,name,role')
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->when($entityType !== '', fn ($q) => $q->where('entity_type', $entityType))
            ->when($action !== '', fn ($q) => $q->where('action', $action));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $startAt = CarbonImmutable::createFromFormat('Y-m-d', $dateFrom, 'Asia/Jakarta')->startOfDay();
            $query->where('created_at', '>=', $startAt);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $endAt = CarbonImmutable::createFromFormat('Y-m-d', $dateTo, 'Asia/Jakarta')->endOfDay();
            $query->where('created_at', '<=', $endAt);
        }

        $logs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'actor_name' => $log->user?->name ?? 'Sistem',
                'actor_role' => $log->user?->role?->value,
                'entity_type' => $log->entity_type,
                'entity_label' => class_basename($log->entity_type),
                'entity_id' => $log->entity_id,
                'action' => $log->action,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip' => $log->ip,
                'created_at' => $log->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ]);

        $users = User::query()->orderBy('name')->get(['id', 'name']);
        $entityTypes = AuditLog::query()->select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type')
            ->map(fn (string $type) => [
                'value' => $type,
                'label' => class_basename($type),
            ]);
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        // Agregasi tren 14 hari terakhir dan komposisi jenis aktivitas di PHP (portabel MySQL 8 / MariaDB).
        $todayJkt = CarbonImmutable::now('Asia/Jakarta')->endOfDay();
        $start14Days = $todayJkt->subDays(13)->startOfDay();
        $dailyBuckets = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $start14Days->addDays($i);
            $key = $day->format('Y-m-d');
            $dailyBuckets[$key] = [
                'date' => $key,
                'label' => $day->locale('id')->translatedFormat('d M'),
                'count' => 0,
            ];
        }

        $recentLogs = AuditLog::query()
            ->where('created_at', '>=', $start14Days)
            ->get(['action', 'created_at']);

        foreach ($recentLogs as $row) {
            if ($row->created_at === null) {
                continue;
            }
            $dayKey = $row->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d');
            if (isset($dailyBuckets[$dayKey])) {
                $dailyBuckets[$dayKey]['count']++;
            }
        }

        $breakdownCounts = [
            'create' => 0,
            'update' => 0,
            'delete_void' => 0,
            'other' => 0,
        ];

        $allActions = AuditLog::query()->pluck('action');
        foreach ($allActions as $rawAction) {
            $lower = strtolower((string) $rawAction);
            if (str_contains($lower, 'void') || str_contains($lower, 'delete') || str_contains($lower, 'destroy') || str_contains($lower, 'discard')) {
                $breakdownCounts['delete_void']++;
            } elseif (str_contains($lower, 'create') || str_contains($lower, 'store') || str_contains($lower, 'confirm') || str_contains($lower, 'upload')) {
                $breakdownCounts['create']++;
            } elseif (str_contains($lower, 'update') || str_contains($lower, 'edit') || str_contains($lower, 'toggle') || str_contains($lower, 'set_default')) {
                $breakdownCounts['update']++;
            } else {
                $breakdownCounts['other']++;
            }
        }

        $actionBreakdown = [
            ['label' => 'Tambah Data', 'value' => $breakdownCounts['create'], 'color' => '#10b981'],
            ['label' => 'Perubahan Data', 'value' => $breakdownCounts['update'], 'color' => '#266df0'],
            ['label' => 'Batal / Hapus', 'value' => $breakdownCounts['delete_void'], 'color' => '#f43f5e'],
            ['label' => 'Periode & Lainnya', 'value' => $breakdownCounts['other'], 'color' => '#f59e0b'],
        ];

        return Inertia::render('audit/Index', [
            'logs' => $logs,
            'users' => $users,
            'entityTypes' => $entityTypes,
            'actions' => $actions,
            'analytics' => [
                'daily_activity' => array_values($dailyBuckets),
                'action_breakdown' => $actionBreakdown,
            ],
            'filters' => [
                'user_id' => $userId,
                'entity_type' => $entityType,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
