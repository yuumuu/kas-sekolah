<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * F2-M3 (A4): Layanan notifikasi sistem in-app (tanpa dependensi SMTP/cron).
 */
class AppNotificationService
{
    public function notifyUser(
        User|int $user,
        string $type,
        string $severity,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?string $dedupeKey = null,
    ): ?AppNotification {
        if (! Schema::hasTable('app_notifications')) {
            return null;
        }

        $userId = $user instanceof User ? $user->id : $user;

        if ($dedupeKey !== null && $dedupeKey !== '') {
            $exists = AppNotification::query()
                ->where('user_id', $userId)
                ->where('dedupe_key', $dedupeKey)
                ->exists();

            if ($exists) {
                return null;
            }
        }

        return AppNotification::query()->create([
            'user_id' => $userId,
            'type' => Str::limit($type, 40, ''),
            'severity' => in_array($severity, ['info', 'success', 'warning', 'danger'], true) ? $severity : 'info',
            'title' => Str::limit(trim($title), 150, ''),
            'message' => Str::limit(trim($message), 500, ''),
            'link_url' => $linkUrl !== null ? Str::limit($linkUrl, 255, '') : null,
            'dedupe_key' => $dedupeKey !== null ? Str::limit($dedupeKey, 120, '') : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Kirim notifikasi ke seluruh pengguna aktif (opsional dibatasi berdasarkan peran).
     *
     * @param  array<int, UserRole|string>|null  $roles
     */
    public function notifyActiveUsers(
        string $type,
        string $severity,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?string $dedupeKey = null,
        ?array $roles = null,
    ): int {
        if (! Schema::hasTable('app_notifications')) {
            return 0;
        }

        $query = User::query()->where('is_active', true);

        if ($roles !== null && $roles !== []) {
            $roleValues = array_map(
                fn (UserRole|string $role): string => $role instanceof UserRole ? $role->value : $role,
                $roles,
            );
            $query->whereIn('role', $roleValues);
        }

        $users = $query->get(['id']);
        $sent = 0;

        foreach ($users as $recipient) {
            $created = $this->notifyUser(
                user: $recipient->id,
                type: $type,
                severity: $severity,
                title: $title,
                message: $message,
                linkUrl: $linkUrl,
                dedupeKey: $dedupeKey,
            );
            if ($created !== null) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * @return array{unread_count: int, recent: array<int, array<string, mixed>>}
     */
    public function getHeaderSummary(User $user, int $limit = 8): array
    {
        if (! Schema::hasTable('app_notifications')) {
            return [
                'unread_count' => 0,
                'recent' => [],
            ];
        }

        $unreadCount = AppNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $recent = AppNotification::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (AppNotification $item): array => $this->formatNotification($item))
            ->all();

        return [
            'unread_count' => $unreadCount,
            'recent' => $recent,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatNotification(AppNotification $item): array
    {
        return [
            'id' => $item->id,
            'type' => $item->type,
            'severity' => $item->severity,
            'title' => $item->title,
            'message' => $item->message,
            'link_url' => $item->link_url,
            'is_read' => $item->isRead(),
            'read_at' => $item->read_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'created_at' => $item->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
        ];
    }

    public function markAsRead(AppNotification $notification, User $actor): void
    {
        if ($notification->user_id !== $actor->id) {
            abort(403, 'Anda tidak memiliki akses ke notifikasi ini.');
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
    }

    public function markAllAsRead(User $actor): int
    {
        if (! Schema::hasTable('app_notifications')) {
            return 0;
        }

        return AppNotification::query()
            ->where('user_id', $actor->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
