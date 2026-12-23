<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\AccountingPeriod;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-AUD-01, FR-AUD-02 & BR-04: Layanan tutup dan buka kembali periode bulanan.
 */
class AccountingPeriodService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly AppNotificationService $notificationService,
    ) {}

    /**
     * Daftar 12 bulan untuk satu tahun kalender beserta status dan jumlah transaksi.
     * Agregasi dilakukan di PHP agar portabel antara MySQL 8 & MariaDB.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listYearPeriods(int $year): array
    {
        $start = sprintf('%04d-01-01', $year);
        $end = sprintf('%04d-12-31', $year);
        $periodPrefix = sprintf('%04d-', $year);

        $records = AccountingPeriod::query()
            ->with(['closedByUser:id,name', 'reopenedByUser:id,name'])
            ->where('period', 'like', $periodPrefix.'%')
            ->get()
            ->keyBy('period');

        $counts = [];
        $transactions = Transaction::query()
            ->whereBetween('trx_date', [$start, $end])
            ->get(['trx_date', 'status']);

        foreach ($transactions as $trx) {
            $key = $trx->trx_date->format('Y-m');
            if (! isset($counts[$key])) {
                $counts[$key] = ['posted' => 0, 'void' => 0];
            }
            if ($trx->status === TransactionStatus::Posted) {
                $counts[$key]['posted']++;
            } else {
                $counts[$key]['void']++;
            }
        }

        $result = [];
        for ($month = 1; $month <= 12; $month++) {
            $periodKey = sprintf('%04d-%02d', $year, $month);
            $record = $records->get($periodKey);
            $label = CarbonImmutable::createFromDate($year, $month, 1, 'Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('F Y');

            $result[] = [
                'period' => $periodKey,
                'label' => $label,
                'status' => $record?->status ?? 'open',
                'posted_count' => $counts[$periodKey]['posted'] ?? 0,
                'void_count' => $counts[$periodKey]['void'] ?? 0,
                'closed_by_name' => $record?->closedByUser?->name,
                'closed_at' => $record?->closed_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
                'reopen_reason' => $record?->reopen_reason,
                'reopened_by_name' => $record?->reopenedByUser?->name,
                'reopened_at' => $record?->reopened_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ];
        }

        return $result;
    }

    public function close(string $period, User $actor, ?string $ip = null): AccountingPeriod
    {
        $this->assertValidPeriodFormat($period);

        $closedRecord = DB::transaction(function () use ($period, $actor, $ip): AccountingPeriod {
            $record = AccountingPeriod::query()
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if ($record !== null && $record->status === 'closed') {
                throw ValidationException::withMessages([
                    'period' => "Periode {$period} sudah dalam keadaan tertutup.",
                ]);
            }

            $oldValues = $record ? [
                'period' => $record->period,
                'status' => $record->status,
            ] : ['period' => $period, 'status' => 'open'];

            if ($record === null) {
                $record = AccountingPeriod::query()->create([
                    'period' => $period,
                    'status' => 'closed',
                    'closed_by' => $actor->id,
                    'closed_at' => now(),
                ]);
            } else {
                $record->update([
                    'status' => 'closed',
                    'closed_by' => $actor->id,
                    'closed_at' => now(),
                ]);
            }

            $this->auditService->record(
                actor: $actor,
                entity: $record,
                action: 'accounting_period.closed',
                oldValues: $oldValues,
                newValues: [
                    'period' => $record->period,
                    'status' => $record->status,
                    'closed_by' => $actor->id,
                ],
                ip: $ip,
            );

            return $record;
        });

        $this->notificationService->notifyActiveUsers(
            type: 'period_closed',
            severity: 'info',
            title: "Periode {$period} Ditutup",
            message: "Periode buku kas {$period} telah ditutup oleh {$actor->name}. Transaksi pada periode ini dikunci.",
            linkUrl: "/laporan/bulanan?period={$period}",
        );

        return $closedRecord;
    }

    public function reopen(string $period, string $reason, User $actor, ?string $ip = null): AccountingPeriod
    {
        $this->assertValidPeriodFormat($period);

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'reopen_reason' => 'Alasan pembukaan kembali periode wajib diisi (FR-AUD-02).',
            ]);
        }

        $reopenedRecord = DB::transaction(function () use ($period, $trimmedReason, $actor, $ip): AccountingPeriod {
            $record = AccountingPeriod::query()
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if ($record === null || $record->status !== 'closed') {
                throw ValidationException::withMessages([
                    'period' => "Periode {$period} tidak sedang dalam keadaan tertutup.",
                ]);
            }

            $oldValues = [
                'period' => $record->period,
                'status' => $record->status,
                'reopen_reason' => $record->reopen_reason,
            ];

            $record->update([
                'status' => 'open',
                'reopen_reason' => $trimmedReason,
                'reopened_by' => $actor->id,
                'reopened_at' => now(),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $record,
                action: 'accounting_period.reopened',
                oldValues: $oldValues,
                newValues: [
                    'period' => $record->period,
                    'status' => $record->status,
                    'reopen_reason' => $trimmedReason,
                    'reopened_by' => $actor->id,
                ],
                ip: $ip,
            );

            return $record;
        });

        $this->notificationService->notifyActiveUsers(
            type: 'period_reopened',
            severity: 'warning',
            title: "Periode {$period} Dibuka Kembali",
            message: "Periode {$period} dibuka kembali oleh {$actor->name}. Alasan: {$trimmedReason}",
            linkUrl: "/laporan/bulanan?period={$period}",
        );

        return $reopenedRecord;
    }

    private function assertValidPeriodFormat(string $period): void
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            throw ValidationException::withMessages([
                'period' => 'Format periode harus YYYY-MM.',
            ]);
        }
    }
}
