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

        return Inertia::render('audit/Index', [
            'logs' => $logs,
            'users' => $users,
            'entityTypes' => $entityTypes,
            'actions' => $actions,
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
