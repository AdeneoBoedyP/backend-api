<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function notifications(User $user): array
    {
        if (! Schema::hasTable('app_notifications')) {
            return [];
        }

        return DB::table('app_notifications')
            ->where('user_id', $user->id)
            ->select($this->selectColumns())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (object $row): array => $this->notificationPayload($row))
            ->all();
    }

    public function markRead(User $user, string $id): int
    {
        if (! Schema::hasTable('app_notifications')) {
            return 0;
        }

        $notificationId = $this->normalizeNotificationId($id);
        if ($notificationId === '') {
            return 0;
        }

        return DB::table('app_notifications')
            ->where('id', $notificationId)
            ->where('user_id', $user->id)
            ->update([
                'read_at' => DB::raw('COALESCE(read_at, NOW())'),
                'updated_at' => now(),
            ]);
    }

    public function markAllRead(User $user): int
    {
        if (! Schema::hasTable('app_notifications')) {
            return 0;
        }

        return DB::table('app_notifications')
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    private function selectColumns(): array
    {
        $columns = ['id', 'title', 'message', 'read_at', 'created_at'];

        foreach (['type', 'action_url', 'action_text'] as $column) {
            if (Schema::hasColumn('app_notifications', $column)) {
                $columns[] = $column;
            }
        }

        return $columns;
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationPayload(object $row): array
    {
        $actionButtonText = $row->action_text ?? null;

        return [
            'id' => 'notif-' . (string) $row->id,
            'title' => $row->title,
            'message' => $row->message,
            'type' => $row->type ?? $this->typeFromTitle((string) $row->title),
            'status' => empty($row->read_at) ? 'baru' : 'dibaca',
            'created_at' => $row->created_at,
            'action_url' => $row->action_url ?? null,
            'has_action' => $actionButtonText !== null && trim((string) $actionButtonText) !== '',
            'action_button_text' => $actionButtonText,
        ];
    }

    private function normalizeNotificationId(string $id): string
    {
        $trimmed = trim($id);
        if (str_starts_with($trimmed, 'notif-')) {
            return substr($trimmed, 6);
        }

        return $trimmed;
    }

    private function typeFromTitle(string $title): string
    {
        $title = strtolower($title);

        if (str_contains($title, 'promo')) {
            return 'promo';
        }

        if (str_contains($title, 'bayar')) {
            return 'payment';
        }

        return 'order';
    }
}
