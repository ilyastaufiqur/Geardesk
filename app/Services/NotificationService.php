<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

class NotificationService
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Membuat notifikasi in-app untuk satu atau beberapa penerima unik.
     *
     * @param array<int, int> $recipientIds
     */
    public function notifyUsers(
        array $recipientIds,
        string $type,
        string $title,
        string $message,
        ?int $ticketId = null,
        ?string $linkUrl = null,
        ?int $excludeActorId = null
    ): void {
        if (!$this->db->tableExists('notifications')) {
            return;
        }

        $uniqueIds = array_unique(array_filter(array_map('intval', $recipientIds), static fn (int $id): bool => $id > 0));
        if ($excludeActorId !== null) {
            $uniqueIds = array_filter($uniqueIds, static fn (int $id): bool => $id !== $excludeActorId);
        }

        if ($uniqueIds === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($uniqueIds as $uid) {
            $this->db->table('notifications')->insert([
                'user_id'    => $uid,
                'ticket_id'  => $ticketId,
                'type'       => $type,
                'title'      => mb_substr($title, 0, 160),
                'message'    => $message,
                'link_url'   => $linkUrl,
                'is_read'    => 0,
                'read_at'    => null,
                'created_at' => $now,
            ]);
        }
    }

    /**
     * Mengambil ID seluruh Admin & Technician aktif.
     *
     * @return array<int, int>
     */
    public function getOperationalStaffIds(): array
    {
        $rows = $this->db->table('users AS u')
            ->select('u.id')
            ->join('roles AS r', 'r.id = u.role_id', 'inner')
            ->whereIn('LOWER(r.slug)', ['admin', 'technician'])
            ->where('u.is_active', 1)
            ->where('u.deleted_at', null)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getForUser(int $userId, int $limit = 50): array
    {
        if (!$this->db->tableExists('notifications') || $userId <= 0) {
            return [];
        }

        return $this->db->table('notifications')
            ->where('user_id', $userId)
            ->orderBy('is_read', 'ASC')
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        if (!$this->db->tableExists('notifications')) {
            return false;
        }

        $this->db->table('notifications')
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->update([
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() > 0;
    }

    public function markAllRead(int $userId): void
    {
        if (!$this->db->tableExists('notifications') || $userId <= 0) {
            return;
        }

        $this->db->table('notifications')
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->update([
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ]);
    }
}
