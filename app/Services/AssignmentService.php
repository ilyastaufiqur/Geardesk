<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

class AssignmentService
{
    private ConnectionInterface $db;
    private AuditLogService $auditService;
    private NotificationService $notifService;

    public function __construct(
        ?ConnectionInterface $db = null,
        ?AuditLogService $auditService = null,
        ?NotificationService $notifService = null
    ) {
        $this->db           = $db ?? Database::connect();
        $this->auditService = $auditService ?? new AuditLogService($this->db);
        $this->notifService = $notifService ?? new NotificationService($this->db);
    }

    /**
     * Teknisi mengambil tiket Open yang belum memiliki PIC secara atomik (anti double claim).
     *
     * @return array{ok: bool, message: string, http_code: int}
     */
    public function selfAssign(int $ticketId, int $technicianId, string $role): array
    {
        if (strtolower($role) !== 'technician') {
            return ['ok' => false, 'message' => 'Hanya role Technician yang dapat melakukan self-assign tiket.', 'http_code' => 403];
        }

        if (!$this->isActiveTechnician($technicianId)) {
            return ['ok' => false, 'message' => 'Akun teknisi tidak aktif atau tidak ditemukan.', 'http_code' => 403];
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        // Row locking pada baris tiket untuk mencegah double claim bersamaan
        $ticket = $this->db->query(
            'SELECT id, ticket_number, status, current_assignee_id FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.', 'http_code' => 404];
        }

        $currentStatus = strtolower((string) ($ticket['status'] ?? ''));
        $currentPicId  = $ticket['current_assignee_id'] !== null ? (int) $ticket['current_assignee_id'] : null;

        if ($currentStatus !== 'open' || $currentPicId !== null) {
            $this->db->transRollback();
            return [
                'ok'        => false,
                'message'   => 'Tiket ' . (string) $ticket['ticket_number'] . ' sudah diambil oleh PIC lain atau tidak lagi berstatus Open.',
                'http_code' => 409,
            ];
        }

        $this->db->table('ticket_assignments')
            ->where('ticket_id', $ticketId)
            ->where('is_active', 1)
            ->update([
                'is_active' => 0,
                'ended_at'  => $now,
            ]);

        $this->db->table('ticket_assignments')->insert([
            'ticket_id'     => $ticketId,
            'technician_id' => $technicianId,
            'assigned_by'   => $technicianId,
            'action_type'   => 'self_assign',
            'reason'        => 'Diambil langsung oleh teknisi (self-assign)',
            'is_active'     => 1,
            'assigned_at'   => $now,
            'ended_at'      => null,
            'created_at'    => $now,
        ]);

        $this->db->table('tickets')
            ->where('id', $ticketId)
            ->update([
                'current_assignee_id' => $technicianId,
                'status'              => 'in_progress',
                'updated_at'          => $now,
            ]);

        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => 'open',
            'to_status'   => 'in_progress',
            'actor_id'    => $technicianId,
            'reason'      => 'Tiket diambil oleh PIC aktif (self-assign)',
            'created_at'  => $now,
        ]);

        $this->auditService->record(
            $technicianId,
            'ticket.self_assigned',
            'tickets',
            (string) $ticketId,
            ['current_assignee_id' => null, 'status' => 'open'],
            ['current_assignee_id' => $technicianId, 'status' => 'in_progress'],
            'Self-assign oleh teknisi'
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal memproses self-assign karena kesalahan transaksi database.', 'http_code' => 500];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Tiket berhasil diambil dan status berubah menjadi In Progress.', 'http_code' => 200];
    }

    /**
     * Admin menugaskan PIC teknisi pada tiket Open atau In Progress.
     *
     * @return array{ok: bool, message: string, http_code: int}
     */
    public function assignByAdmin(int $ticketId, int $adminId, string $role, int $technicianId): array
    {
        if (strtolower($role) !== 'admin') {
            return ['ok' => false, 'message' => 'Hanya Admin yang dapat menugaskan PIC secara langsung.', 'http_code' => 403];
        }

        if (!$this->isActiveTechnician($technicianId)) {
            return ['ok' => false, 'message' => 'Teknisi tujuan tidak valid atau tidak aktif.', 'http_code' => 422];
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, status, current_assignee_id FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.', 'http_code' => 404];
        }

        $status = strtolower((string) ($ticket['status'] ?? ''));
        if (!in_array($status, ['open', 'in_progress'], true)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'PIC hanya dapat ditugaskan pada tiket berstatus Open atau In Progress.', 'http_code' => 422];
        }

        $prevPicId = $ticket['current_assignee_id'] !== null ? (int) $ticket['current_assignee_id'] : null;
        if ($prevPicId === $technicianId && $status === 'in_progress') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Teknisi tersebut sudah menjadi PIC aktif pada tiket ini.', 'http_code' => 422];
        }

        $this->db->table('ticket_assignments')
            ->where('ticket_id', $ticketId)
            ->where('is_active', 1)
            ->update([
                'is_active' => 0,
                'ended_at'  => $now,
            ]);

        $this->db->table('ticket_assignments')->insert([
            'ticket_id'     => $ticketId,
            'technician_id' => $technicianId,
            'assigned_by'   => $adminId,
            'action_type'   => 'admin_assign',
            'reason'        => 'Ditugaskan oleh Admin',
            'is_active'     => 1,
            'assigned_at'   => $now,
            'ended_at'      => null,
            'created_at'    => $now,
        ]);

        $nextStatus = $status === 'open' ? 'in_progress' : $status;

        $this->db->table('tickets')
            ->where('id', $ticketId)
            ->update([
                'current_assignee_id' => $technicianId,
                'status'              => $nextStatus,
                'updated_at'          => $now,
            ]);

        if ($status !== $nextStatus) {
            $this->db->table('ticket_status_histories')->insert([
                'ticket_id'   => $ticketId,
                'from_status' => $status,
                'to_status'   => $nextStatus,
                'actor_id'    => $adminId,
                'reason'      => 'Status diperbarui saat penugasan PIC oleh Admin',
                'created_at'  => $now,
            ]);
        }

        $this->auditService->record(
            $adminId,
            'ticket.assigned',
            'tickets',
            (string) $ticketId,
            ['current_assignee_id' => $prevPicId, 'status' => $status],
            ['current_assignee_id' => $technicianId, 'status' => $nextStatus],
            'Penugasan PIC oleh Admin'
        );

        $this->notifService->notifyUsers(
            [$technicianId],
            'ticket_assigned',
            'Penugasan Tiket: ' . (string) $ticket['ticket_number'],
            'Anda ditugaskan sebagai PIC aktif pada tiket ini.',
            $ticketId,
            'tickets/' . $ticketId,
            $adminId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal menyimpan penugasan PIC.', 'http_code' => 500];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'PIC teknisi berhasil ditetapkan.', 'http_code' => 200];
    }

    /**
     * Transfer/reassign tiket ke teknisi lain (Admin atau PIC aktif) dengan alasan wajib.
     *
     * @return array{ok: bool, message: string, http_code: int}
     */
    public function transfer(int $ticketId, int $actorId, string $role, int $toTechnicianId, string $reason): array
    {
        $role     = strtolower($role);
        $cleanRsn = trim($reason);

        if (!in_array($role, ['admin', 'technician'], true)) {
            return ['ok' => false, 'message' => 'Anda tidak memiliki hak untuk melakukan transfer PIC.', 'http_code' => 403];
        }

        if ($cleanRsn === '') {
            return ['ok' => false, 'message' => 'Alasan transfer PIC wajib diisi.', 'http_code' => 422];
        }

        if (!$this->isActiveTechnician($toTechnicianId)) {
            return ['ok' => false, 'message' => 'Teknisi tujuan transfer tidak aktif atau tidak ditemukan.', 'http_code' => 422];
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, status, current_assignee_id FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.', 'http_code' => 404];
        }

        $status       = strtolower((string) ($ticket['status'] ?? ''));
        $currentPicId = $ticket['current_assignee_id'] !== null ? (int) $ticket['current_assignee_id'] : null;

        if (!in_array($status, ['open', 'in_progress', 'pending'], true)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transfer PIC hanya dapat dilakukan pada tiket yang masih aktif ditangani.', 'http_code' => 422];
        }

        if ($role === 'technician' && $currentPicId !== $actorId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Hanya PIC aktif saat ini yang dapat mentransfer tiket.', 'http_code' => 403];
        }

        if ($currentPicId === $toTechnicianId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Teknisi tujuan sama dengan PIC aktif saat ini.', 'http_code' => 422];
        }

        $this->db->table('ticket_assignments')
            ->where('ticket_id', $ticketId)
            ->where('is_active', 1)
            ->update([
                'is_active' => 0,
                'ended_at'  => $now,
            ]);

        $this->db->table('ticket_assignments')->insert([
            'ticket_id'     => $ticketId,
            'technician_id' => $toTechnicianId,
            'assigned_by'   => $actorId,
            'action_type'   => 'transfer',
            'reason'        => $cleanRsn,
            'is_active'     => 1,
            'assigned_at'   => $now,
            'ended_at'      => null,
            'created_at'    => $now,
        ]);

        $nextStatus = $status === 'open' ? 'in_progress' : $status;

        $this->db->table('tickets')
            ->where('id', $ticketId)
            ->update([
                'current_assignee_id' => $toTechnicianId,
                'status'              => $nextStatus,
                'updated_at'          => $now,
            ]);

        if ($status !== $nextStatus) {
            $this->db->table('ticket_status_histories')->insert([
                'ticket_id'   => $ticketId,
                'from_status' => $status,
                'to_status'   => $nextStatus,
                'actor_id'    => $actorId,
                'reason'      => 'Status diperbarui saat transfer PIC: ' . $cleanRsn,
                'created_at'  => $now,
            ]);
        }

        $this->auditService->record(
            $actorId,
            'ticket.transferred',
            'tickets',
            (string) $ticketId,
            ['current_assignee_id' => $currentPicId, 'status' => $status],
            ['current_assignee_id' => $toTechnicianId, 'status' => $nextStatus],
            $cleanRsn
        );

        $this->notifService->notifyUsers(
            [$toTechnicianId],
            'ticket_transferred',
            'Transfer PIC: ' . (string) $ticket['ticket_number'],
            'Tiket ditransfer kepada Anda. Alasan: ' . $cleanRsn,
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal memproses transfer PIC.', 'http_code' => 500];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'PIC tiket berhasil ditransfer.', 'http_code' => 200];
    }

    /**
     * Mengambil daftar teknisi aktif untuk pilihan Assign / Transfer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveTechnicians(): array
    {
        return $this->db->table('users AS u')
            ->select('u.id, u.name, u.email, d.name AS department_name')
            ->join('roles AS r', 'r.id = u.role_id', 'inner')
            ->join('departments AS d', 'd.id = u.department_id', 'left')
            ->where('LOWER(r.slug)', 'technician')
            ->where('u.is_active', 1)
            ->where('u.deleted_at', null)
            ->orderBy('u.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Mengambil riwayat assignment lengkap untuk sebuah tiket.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAssignmentHistories(int $ticketId): array
    {
        return $this->db->table('ticket_assignments AS ta')
            ->select(
                'ta.*, tech.name AS technician_name, tech.email AS technician_email, ' .
                    'actor.name AS assigned_by_name'
            )
            ->join('users AS tech', 'tech.id = ta.technician_id', 'left')
            ->join('users AS actor', 'actor.id = ta.assigned_by', 'left')
            ->where('ta.ticket_id', $ticketId)
            ->orderBy('ta.assigned_at', 'DESC')
            ->orderBy('ta.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function isActiveTechnician(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $row = $this->db->table('users AS u')
            ->select('u.id')
            ->join('roles AS r', 'r.id = u.role_id', 'inner')
            ->where('u.id', $userId)
            ->where('LOWER(r.slug)', 'technician')
            ->where('u.is_active', 1)
            ->where('u.deleted_at', null)
            ->get()
            ->getRowArray();

        return $row !== null;
    }
}
