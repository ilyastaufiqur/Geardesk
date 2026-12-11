<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Database;

class TicketService
{
    public const MAX_ATTACHMENTS = 3;
    public const MAX_FILE_BYTES  = 2097152; // 2 MB
    public const ALLOWED_MIMES   = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private ConnectionInterface $db;
    private SlaCalculatorService $slaService;
    private NotificationService $notifService;
    private AuditLogService $auditService;

    public function __construct(
        ?ConnectionInterface $db = null,
        ?SlaCalculatorService $slaService = null,
        ?NotificationService $notifService = null,
        ?AuditLogService $auditService = null
    ) {
        $this->db           = $db ?? Database::connect();
        $this->slaService   = $slaService ?? new SlaCalculatorService($this->db);
        $this->notifService = $notifService ?? new NotificationService($this->db);
        $this->auditService = $auditService ?? new AuditLogService($this->db);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<int, UploadedFile> $files
     * @return array{ok: bool, message: string, ticket_id: ?int, ticket_number: ?string}
     */
    public function createTicket(int $requesterId, ?int $requesterDeptId, array $input, array $files = []): array
    {
        $categoryId  = (int) ($input['category_id'] ?? 0);
        $subject     = trim((string) ($input['subject'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $assetCode   = strtoupper(trim((string) ($input['asset_code'] ?? '')));
        $roomIdInput = isset($input['room_id']) && $input['room_id'] !== '' ? (int) $input['room_id'] : null;
        $manualLoc   = trim((string) ($input['manual_location'] ?? ''));

        $category = $this->db->table('ticket_categories')
            ->where('id', $categoryId)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if ($category === null) {
            return ['ok' => false, 'message' => 'Kategori tiket tidak valid atau tidak aktif.', 'ticket_id' => null, 'ticket_number' => null];
        }

        $assetId     = null;
        $assetDeptId = $requesterDeptId;
        $snapBldId   = null;
        $snapFlrId   = null;
        $snapRoomId  = null;
        $snapText    = null;

        if ($assetCode !== '') {
            $asset = $this->db->table('assets AS a')
                ->select(
                    'a.id, a.asset_code, a.name, a.status, a.department_id, a.room_id, ' .
                        'r.code AS room_code, r.name AS room_name, f.id AS floor_id, f.name AS floor_name, ' .
                        'b.id AS building_id, b.name AS building_name'
                )
                ->join('rooms AS r', 'r.id = a.room_id', 'left')
                ->join('floors AS f', 'f.id = r.floor_id', 'left')
                ->join('buildings AS b', 'b.id = f.building_id', 'left')
                ->where('a.asset_code', $assetCode)
                ->where('a.deleted_at', null)
                ->get()
                ->getRowArray();

            if ($asset === null) {
                return ['ok' => false, 'message' => 'Kode aset ' . $assetCode . ' tidak ditemukan.', 'ticket_id' => null, 'ticket_number' => null];
            }

            if (strtolower((string) ($asset['status'] ?? '')) !== 'active') {
                return ['ok' => false, 'message' => 'Aset ' . $assetCode . ' tidak berstatus aktif sehingga tidak dapat dibuatkan tiket.', 'ticket_id' => null, 'ticket_number' => null];
            }

            $assetId     = (int) $asset['id'];
            $assetDeptId = $asset['department_id'] !== null ? (int) $asset['department_id'] : $requesterDeptId;
            $snapBldId   = $asset['building_id'] !== null ? (int) $asset['building_id'] : null;
            $snapFlrId   = $asset['floor_id'] !== null ? (int) $asset['floor_id'] : null;
            $snapRoomId  = $asset['room_id'] !== null ? (int) $asset['room_id'] : null;

            $parts = array_filter([
                $asset['building_name'] ?? null,
                $asset['floor_name'] ?? null,
                $asset['room_name'] ?? null,
            ]);
            $snapText = $parts !== [] ? implode(' > ', $parts) : ($manualLoc !== '' ? $manualLoc : 'Lokasi Aset Belum Ditentukan');
        } else {
            if ($roomIdInput !== null) {
                $room = $this->db->table('rooms AS r')
                    ->select('r.id, r.name AS room_name, f.id AS floor_id, f.name AS floor_name, b.id AS building_id, b.name AS building_name')
                    ->join('floors AS f', 'f.id = r.floor_id', 'left')
                    ->join('buildings AS b', 'b.id = f.building_id', 'left')
                    ->where('r.id', $roomIdInput)
                    ->where('r.deleted_at', null)
                    ->get()
                    ->getRowArray();

                if ($room !== null) {
                    $snapRoomId = (int) $room['id'];
                    $snapFlrId  = $room['floor_id'] !== null ? (int) $room['floor_id'] : null;
                    $snapBldId  = $room['building_id'] !== null ? (int) $room['building_id'] : null;
                    $parts      = array_filter([$room['building_name'] ?? null, $room['floor_name'] ?? null, $room['room_name'] ?? null]);
                    $snapText   = implode(' > ', $parts);
                }
            }

            if ($snapText === null || $snapText === '') {
                $snapText = $manualLoc !== '' ? $manualLoc : 'Non-Aset (Lokasi Umum)';
            }
        }

        $validatedUploads = $this->validateAttachmentFiles($files);
        if (!$validatedUploads['ok']) {
            return ['ok' => false, 'message' => $validatedUploads['message'], 'ticket_id' => null, 'ticket_number' => null];
        }

        $now          = date('Y-m-d H:i:s');
        $ticketNumber = $this->generateTicketNumber();
        $priority     = 'medium';

        $uploadDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tickets';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0750, true);
        }

        $savedFiles = [];
        foreach ($validatedUploads['items'] as $item) {
            /** @var UploadedFile $file */
            $file       = $item['file'];
            $ext        = $item['ext'];
            $mime       = $item['mime'];
            $size       = $item['size'];
            $origName   = $this->sanitizeOriginalFilename((string) $file->getClientName());
            $storedName = bin2hex(random_bytes(16)) . '.' . $ext;

            if (!$file->move($uploadDir, $storedName)) {
                $this->cleanupFiles($uploadDir, array_column($savedFiles, 'stored_name'));
                return ['ok' => false, 'message' => 'Gagal menyimpan file lampiran ke penyimpanan server.', 'ticket_id' => null, 'ticket_number' => null];
            }

            $savedFiles[] = [
                'uploaded_by'   => $requesterId,
                'original_name' => $origName,
                'stored_name'   => $storedName,
                'mime_type'     => $mime,
                'file_size'     => $size,
                'created_at'    => $now,
            ];
        }

        $this->db->transStart();
        $this->db->table('tickets')->insert([
            'ticket_number'          => $ticketNumber,
            'requester_id'           => $requesterId,
            'asset_id'               => $assetId,
            'category_id'            => $categoryId,
            'department_id'          => $assetDeptId,
            'current_assignee_id'    => null,
            'subject'                => $subject,
            'description'            => $description,
            'priority'               => $priority,
            'status'                 => 'open',
            'location_snapshot_text' => $snapText,
            'snapshot_building_id'   => $snapBldId,
            'snapshot_floor_id'      => $snapFlrId,
            'snapshot_room_id'       => $snapRoomId,
            'reopen_count'           => 0,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);
        $ticketId = (int) $this->db->insertID();

        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => null,
            'to_status'   => 'open',
            'actor_id'    => $requesterId,
            'reason'      => 'Tiket baru dibuat oleh pengguna',
            'created_at'  => $now,
        ]);

        foreach ($savedFiles as $sf) {
            $sf['ticket_id'] = $ticketId;
            $this->db->table('ticket_attachments')->insert($sf);
        }

        $this->slaService->initializeForTicket($ticketId, $priority, $now);

        $this->auditService->record(
            $requesterId,
            'ticket.created',
            'tickets',
            (string) $ticketId,
            null,
            [
                'ticket_number'          => $ticketNumber,
                'asset_id'               => $assetId,
                'category_id'            => $categoryId,
                'priority'               => $priority,
                'status'                 => 'open',
                'location_snapshot_text' => $snapText,
            ],
            'Pembuatan tiket baru'
        );

        $staffIds = $this->notifService->getOperationalStaffIds();
        $this->notifService->notifyUsers(
            $staffIds,
            'ticket_created',
            'Tiket Baru: ' . $ticketNumber,
            'Tiket baru "' . $subject . '" masuk ke antrean.',
            $ticketId,
            'tickets/' . $ticketId,
            $requesterId
        );
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            $this->cleanupFiles($uploadDir, array_column($savedFiles, 'stored_name'));
            return ['ok' => false, 'message' => 'Gagal menyimpan tiket ke database.', 'ticket_id' => null, 'ticket_number' => null];
        }

        return [
            'ok'            => true,
            'message'       => 'Tiket ' . $ticketNumber . ' berhasil dibuat.',
            'ticket_id'     => $ticketId,
            'ticket_number' => $ticketNumber,
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function addComment(int $ticketId, int $userId, string $role, string $body): array
    {
        $cleanBody = trim($body);
        if ($cleanBody === '') {
            return ['ok' => false, 'message' => 'Isi komentar tidak boleh kosong.'];
        }

        $ticket = $this->db->table('tickets')->where('id', $ticketId)->get()->getRowArray();
        if ($ticket === null) {
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if (!$this->canViewTicket($ticket, $userId, $role)) {
            return ['ok' => false, 'message' => 'Anda tidak berwenang menambahkan komentar pada tiket ini.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('ticket_comments')->insert([
            'ticket_id'  => $ticketId,
            'user_id'    => $userId,
            'body'       => $cleanBody,
            'created_at' => $now,
        ]);

        if (strtolower($role) === 'technician' && (int) ($ticket['current_assignee_id'] ?? 0) === $userId && empty($ticket['first_responded_at'])) {
            $this->db->table('tickets')->where('id', $ticketId)->update([
                'first_responded_at' => $now,
                'updated_at'         => $now,
            ]);
            $this->slaService->markResponseMet($ticketId, $now);
        }

        $recipients = array_filter([
            (int) ($ticket['requester_id'] ?? 0),
            (int) ($ticket['current_assignee_id'] ?? 0),
        ]);
        $this->notifService->notifyUsers(
            $recipients,
            'ticket_comment',
            'Komentar Baru pada ' . (string) $ticket['ticket_number'],
            mb_substr($cleanBody, 0, 140),
            $ticketId,
            'tickets/' . $ticketId,
            $userId
        );
        $this->db->transComplete();

        return ['ok' => true, 'message' => 'Komentar berhasil ditambahkan.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function changePriority(int $ticketId, int $actorId, string $role, string $toPriority, string $reason): array
    {
        $role     = strtolower($role);
        $to       = strtolower(trim($toPriority));
        $cleanRsn = trim($reason);

        if (!in_array($role, ['admin', 'technician'], true)) {
            return ['ok' => false, 'message' => 'Hanya Admin atau Technician yang dapat mengubah prioritas tiket.'];
        }

        if (!in_array($to, ['critical', 'high', 'medium', 'low'], true)) {
            return ['ok' => false, 'message' => 'Nilai prioritas tidak valid.'];
        }

        if ($cleanRsn === '') {
            return ['ok' => false, 'message' => 'Alasan perubahan prioritas wajib diisi.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, requester_id, current_assignee_id, priority, status, first_responded_at FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if (in_array(strtolower((string) ($ticket['status'] ?? '')), ['resolved', 'closed'], true)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Prioritas tiket yang sudah Resolved atau Closed tidak dapat diubah.'];
        }

        $from = strtolower((string) ($ticket['priority'] ?? 'medium'));
        if ($from === $to) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Prioritas baru sama dengan prioritas saat ini.'];
        }

        $ticketUpdate = [
            'priority'   => $to,
            'updated_at' => $now,
        ];

        $isFirstTechAction = $role === 'technician'
            && (int) ($ticket['current_assignee_id'] ?? 0) === $actorId
            && empty($ticket['first_responded_at']);
        if ($isFirstTechAction) {
            $ticketUpdate['first_responded_at'] = $now;
        }

        $this->db->table('tickets')->where('id', $ticketId)->update($ticketUpdate);

        if ($isFirstTechAction) {
            $this->slaService->markResponseMet($ticketId, $now);
        }

        $this->db->table('ticket_priority_histories')->insert([
            'ticket_id'     => $ticketId,
            'from_priority' => $from,
            'to_priority'   => $to,
            'actor_id'      => $actorId,
            'reason'        => $cleanRsn,
            'created_at'    => $now,
        ]);
        $this->slaService->recalculateOnPriorityChange($ticketId, $to, $now);

        $this->auditService->record(
            $actorId,
            'ticket.priority_changed',
            'tickets',
            (string) $ticketId,
            ['priority' => $from],
            ['priority' => $to],
            $cleanRsn
        );

        $this->notifService->notifyUsers(
            [(int) $ticket['requester_id'], (int) ($ticket['current_assignee_id'] ?? 0)],
            'priority_changed',
            'Prioritas Diubah: ' . (string) $ticket['ticket_number'],
            'Prioritas diubah dari ' . strtoupper($from) . ' ke ' . strtoupper($to) . ' (' . $cleanRsn . ').',
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal mengubah prioritas tiket.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Prioritas tiket berhasil diperbarui menjadi ' . strtoupper($to) . ' dan SLA dihitung ulang.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function markPending(int $ticketId, int $actorId, string $role, string $reason): array
    {
        $role     = strtolower($role);
        $cleanRsn = trim($reason);

        if ($role !== 'technician') {
            return ['ok' => false, 'message' => 'Hanya PIC aktif (Technician) yang dapat menandai tiket Pending.'];
        }

        if ($cleanRsn === '') {
            return ['ok' => false, 'message' => 'Alasan Pending wajib diisi.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, requester_id, current_assignee_id, status, first_responded_at FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if ((int) ($ticket['current_assignee_id'] ?? 0) !== $actorId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Hanya PIC aktif pada tiket ini yang dapat mengubah status ke Pending.'];
        }

        if (strtolower((string) ($ticket['status'] ?? '')) !== 'in_progress') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Status Pending hanya dapat diatur dari status In Progress.'];
        }

        $ticketUpdate = [
            'status'     => 'pending',
            'updated_at' => $now,
        ];
        $isFirstTechAction = empty($ticket['first_responded_at']);
        if ($isFirstTechAction) {
            $ticketUpdate['first_responded_at'] = $now;
        }

        $this->db->table('tickets')->where('id', $ticketId)->update($ticketUpdate);

        if ($isFirstTechAction) {
            $this->slaService->markResponseMet($ticketId, $now);
        }

        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => 'in_progress',
            'to_status'   => 'pending',
            'actor_id'    => $actorId,
            'reason'      => $cleanRsn,
            'created_at'  => $now,
        ]);
        $this->slaService->pauseResolution($ticketId, $now, $cleanRsn);

        $this->auditService->record(
            $actorId,
            'ticket.pending',
            'tickets',
            (string) $ticketId,
            ['status' => 'in_progress'],
            ['status' => 'pending'],
            $cleanRsn
        );

        $this->notifService->notifyUsers(
            [(int) $ticket['requester_id']],
            'ticket_pending',
            'Tiket Ditunda (Pending): ' . (string) $ticket['ticket_number'],
            'Alasan: ' . $cleanRsn,
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal menandai tiket sebagai Pending.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Tiket ditandai Pending; Resolution SLA dijeda.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function resumeFromPending(int $ticketId, int $actorId, string $role): array
    {
        $role = strtolower($role);
        if ($role !== 'technician') {
            return ['ok' => false, 'message' => 'Hanya PIC aktif (Technician) yang dapat melanjutkan tiket Pending.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, requester_id, current_assignee_id, status FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if ((int) ($ticket['current_assignee_id'] ?? 0) !== $actorId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Hanya PIC aktif pada tiket ini yang dapat melanjutkan tiket.'];
        }

        if (strtolower((string) ($ticket['status'] ?? '')) !== 'pending') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak sedang dalam status Pending.'];
        }

        $this->db->table('tickets')->where('id', $ticketId)->update([
            'status'     => 'in_progress',
            'updated_at' => $now,
        ]);
        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => 'pending',
            'to_status'   => 'in_progress',
            'actor_id'    => $actorId,
            'reason'      => 'Penanganan dilanjutkan oleh PIC aktif',
            'created_at'  => $now,
        ]);
        $this->slaService->resumeResolution($ticketId, $now);

        $this->auditService->record(
            $actorId,
            'ticket.resumed',
            'tickets',
            (string) $ticketId,
            ['status' => 'pending'],
            ['status' => 'in_progress'],
            'Penanganan dilanjutkan oleh PIC aktif'
        );

        $this->notifService->notifyUsers(
            [(int) $ticket['requester_id']],
            'ticket_resumed',
            'Penanganan Dilanjutkan: ' . (string) $ticket['ticket_number'],
            'Teknisi kembali menangani tiket Anda.',
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal melanjutkan tiket dari Pending.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Tiket dilanjutkan kembali ke In Progress dengan sisa SLA.'];
    }

    /**
     * Menyelesaikan tiket (Resolve) oleh PIC aktif dengan dokumentasi wajib tanpa menimpa episode lama.
     *
     * @return array{ok: bool, message: string}
     */
    public function resolveTicket(
        int $ticketId,
        int $actorId,
        string $role,
        string $diagnosis,
        string $actionTaken,
        string $solution
    ): array {
        if (strtolower($role) !== 'technician') {
            return ['ok' => false, 'message' => 'Hanya PIC aktif (Technician) yang dapat menyelesaikan tiket.'];
        }

        $cleanDiag = trim($diagnosis);
        $cleanAct  = trim($actionTaken);
        $cleanSol  = trim($solution);

        if ($cleanDiag === '' || $cleanAct === '' || $cleanSol === '') {
            return ['ok' => false, 'message' => 'Diagnosis, Tindakan, dan Solusi wajib diisi seluruhnya sebelum Resolve.'];
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, requester_id, current_assignee_id, status, first_responded_at FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if ((int) ($ticket['current_assignee_id'] ?? 0) !== $actorId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Hanya PIC aktif pada tiket ini yang berhak melakukan Resolve.'];
        }

        $status = strtolower((string) ($ticket['status'] ?? ''));
        if ($status !== 'in_progress') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Resolve hanya dapat dilakukan saat status tiket adalah In Progress.'];
        }

        $lastEpisodeRow = $this->db->table('ticket_resolutions')
            ->selectMax('episode_number', 'max_ep')
            ->where('ticket_id', $ticketId)
            ->get()
            ->getRowArray();
        $nextEpisode = ((int) ($lastEpisodeRow['max_ep'] ?? 0)) + 1;

        $this->db->table('ticket_resolutions')->insert([
            'ticket_id'      => $ticketId,
            'episode_number' => $nextEpisode,
            'diagnosis'      => $cleanDiag,
            'action_taken'   => $cleanAct,
            'solution'       => $cleanSol,
            'resolved_by'    => $actorId,
            'resolved_at'    => $now,
            'created_at'     => $now,
        ]);

        $confirmDeadline = $this->slaService->calculateConfirmationDeadline($now);

        $updateTicket = [
            'status'                   => 'resolved',
            'resolved_at'              => $now,
            'confirmation_deadline_at' => $confirmDeadline,
            'updated_at'               => $now,
        ];

        if (empty($ticket['first_responded_at'])) {
            $updateTicket['first_responded_at'] = $now;
            $this->slaService->markResponseMet($ticketId, $now);
        }

        $this->db->table('tickets')->where('id', $ticketId)->update($updateTicket);

        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => 'in_progress',
            'to_status'   => 'resolved',
            'actor_id'    => $actorId,
            'reason'      => 'Tiket diselesaikan (Episode #' . $nextEpisode . '): ' . mb_substr($cleanSol, 0, 120),
            'created_at'  => $now,
        ]);

        $this->slaService->markResolutionMet($ticketId, $now);

        $this->auditService->record(
            $actorId,
            'ticket.resolved',
            'tickets',
            (string) $ticketId,
            ['status' => 'in_progress'],
            ['status' => 'resolved', 'episode_number' => $nextEpisode],
            'Tiket diselesaikan (Episode #' . $nextEpisode . ')'
        );

        $this->notifService->notifyUsers(
            [(int) $ticket['requester_id']],
            'ticket_resolved',
            'Tiket Selesai: ' . (string) $ticket['ticket_number'],
            'Tiket telah ditandai Resolved. Silakan konfirmasi selesai atau ajukan Reopen sebelum ' . $confirmDeadline . '.',
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal menyimpan penyelesaian tiket.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Tiket berhasil ditandai Resolved (Episode #' . $nextEpisode . ').'];
    }

    /**
     * Employee mengonfirmasi tiket Resolved menjadi Closed.
     *
     * @return array{ok: bool, message: string}
     */
    public function confirmResolved(int $ticketId, int $actorId, string $role): array
    {
        if (strtolower($role) !== 'employee') {
            return ['ok' => false, 'message' => 'Hanya Employee pemilik tiket yang dapat mengonfirmasi penyelesaian.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, requester_id, current_assignee_id, status FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if ((int) ($ticket['requester_id'] ?? 0) !== $actorId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Anda hanya dapat mengonfirmasi tiket milik Anda sendiri.'];
        }

        if (strtolower((string) ($ticket['status'] ?? '')) !== 'resolved') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Hanya tiket berstatus Resolved yang dapat dikonfirmasi selesai.'];
        }

        $this->db->table('tickets')->where('id', $ticketId)->update([
            'status'     => 'closed',
            'closed_at'  => $now,
            'updated_at' => $now,
        ]);

        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => 'resolved',
            'to_status'   => 'closed',
            'actor_id'    => $actorId,
            'reason'      => 'Dikonfirmasi selesai oleh pelapor (Employee)',
            'created_at'  => $now,
        ]);

        $this->notifService->notifyUsers(
            [(int) ($ticket['current_assignee_id'] ?? 0)],
            'ticket_closed',
            'Tiket Ditutup: ' . (string) $ticket['ticket_number'],
            'Pelapor telah mengonfirmasi penyelesaian tiket.',
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        $this->auditService->record(
            $actorId,
            'ticket.confirmed_closed',
            'tickets',
            (string) $ticketId,
            ['status' => 'resolved'],
            ['status' => 'closed'],
            'Dikonfirmasi selesai oleh pelapor (Employee)'
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal menutup tiket.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Terima kasih. Tiket telah dikonfirmasi selesai dan berstatus Closed.'];
    }

    /**
     * Employee mengajukan Reopen maksimal 1 kali dalam jendela 2 hari kerja efektif.
     *
     * @return array{ok: bool, message: string}
     */
    public function reopenTicket(int $ticketId, int $actorId, string $role, string $reason): array
    {
        if (strtolower($role) !== 'employee') {
            return ['ok' => false, 'message' => 'Hanya Employee pemilik tiket yang dapat mengajukan Reopen.'];
        }

        $cleanRsn = trim($reason);
        if ($cleanRsn === '') {
            return ['ok' => false, 'message' => 'Alasan Reopen wajib diisi.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $ticket = $this->db->query(
            'SELECT id, ticket_number, requester_id, current_assignee_id, status, reopen_count, confirmation_deadline_at FROM tickets WHERE id = ? FOR UPDATE',
            [$ticketId]
        )->getRowArray();

        if ($ticket === null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket tidak ditemukan.'];
        }

        if ((int) ($ticket['requester_id'] ?? 0) !== $actorId) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Anda hanya dapat mengajukan Reopen pada tiket milik Anda sendiri.'];
        }

        $status = strtolower((string) ($ticket['status'] ?? ''));
        if ($status !== 'resolved') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tiket yang sudah Closed atau belum Resolved tidak dapat di-Reopen.'];
        }

        $existingReopen = $this->db->table('ticket_reopen_histories')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ((int) ($ticket['reopen_count'] ?? 0) >= 1 || $existingReopen !== null) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Batas maksimum Reopen (1 kali per tiket) telah tercapai. Silakan buat tiket baru.'];
        }

        if (!empty($ticket['confirmation_deadline_at']) && strtotime($now) > strtotime((string) $ticket['confirmation_deadline_at'])) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Batas waktu Reopen (2 hari kerja efektif) telah berakhir. Silakan buat tiket baru.'];
        }

        $this->db->table('ticket_reopen_histories')->insert([
            'ticket_id'   => $ticketId,
            'reopened_by' => $actorId,
            'reason'      => $cleanRsn,
            'reopened_at' => $now,
            'created_at'  => $now,
        ]);

        $this->db->table('tickets')->where('id', $ticketId)->update([
            'status'                   => 'in_progress',
            'reopen_count'             => 1,
            'confirmation_deadline_at' => null,
            'updated_at'               => $now,
        ]);

        $this->db->table('ticket_status_histories')->insert([
            'ticket_id'   => $ticketId,
            'from_status' => 'resolved',
            'to_status'   => 'in_progress',
            'actor_id'    => $actorId,
            'reason'      => 'Tiket di-Reopen oleh pelapor: ' . $cleanRsn,
            'created_at'  => $now,
        ]);

        $this->slaService->reopenResolution($ticketId, $now);

        $this->auditService->record(
            $actorId,
            'ticket.reopened',
            'tickets',
            (string) $ticketId,
            ['status' => 'resolved', 'reopen_count' => (int) ($ticket['reopen_count'] ?? 0)],
            ['status' => 'in_progress', 'reopen_count' => 1],
            $cleanRsn
        );

        $this->notifService->notifyUsers(
            [(int) ($ticket['current_assignee_id'] ?? 0)],
            'ticket_reopened',
            'Tiket Di-Reopen: ' . (string) $ticket['ticket_number'],
            'Pelapor membuka kembali tiket dengan alasan: ' . $cleanRsn,
            $ticketId,
            'tickets/' . $ticketId,
            $actorId
        );

        if (!$this->db->transStatus()) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal memproses Reopen tiket.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Tiket berhasil dibuka kembali (In Progress) dan sisa SLA dilanjutkan.'];
    }

    /**
     * Menutup otomatis tiket Resolved yang melewati confirmation_deadline_at secara idempoten.
     */
    public function autoCloseExpiredTickets(?string $referenceNow = null): int
    {
        $now = $referenceNow ?? date('Y-m-d H:i:s');

        $candidates = $this->db->table('tickets')
            ->select('id')
            ->where('status', 'resolved')
            ->where('confirmation_deadline_at IS NOT NULL', null, false)
            ->where('confirmation_deadline_at <=', $now)
            ->get()
            ->getResultArray();

        $closedCount = 0;

        foreach ($candidates as $cand) {
            $tid = (int) $cand['id'];
            $this->db->transBegin();

            $row = $this->db->query(
                'SELECT id, ticket_number, requester_id, current_assignee_id, status, confirmation_deadline_at FROM tickets WHERE id = ? FOR UPDATE',
                [$tid]
            )->getRowArray();

            if (
                $row === null ||
                strtolower((string) ($row['status'] ?? '')) !== 'resolved' ||
                empty($row['confirmation_deadline_at']) ||
                strtotime((string) $row['confirmation_deadline_at']) > strtotime($now)
            ) {
                $this->db->transRollback();
                continue;
            }

            $this->db->table('tickets')->where('id', $tid)->update([
                'status'     => 'closed',
                'closed_at'  => $now,
                'updated_at' => $now,
            ]);

            $this->db->table('ticket_status_histories')->insert([
                'ticket_id'   => $tid,
                'from_status' => 'resolved',
                'to_status'   => 'closed',
                'actor_id'    => null,
                'reason'      => 'Auto-close otomatis setelah melewati batas konfirmasi 2 hari kerja',
                'created_at'  => $now,
            ]);

            $this->notifService->notifyUsers(
                [(int) ($row['requester_id'] ?? 0), (int) ($row['current_assignee_id'] ?? 0)],
                'ticket_auto_closed',
                'Auto-Close: ' . (string) $row['ticket_number'],
                'Tiket ditutup otomatis karena batas waktu konfirmasi 2 hari kerja telah berakhir.',
                $tid,
                'tickets/' . $tid
            );

            $this->auditService->record(
                null,
                'ticket.auto_closed',
                'tickets',
                (string) $tid,
                ['status' => 'resolved'],
                ['status' => 'closed'],
                'Auto-close otomatis setelah melewati batas konfirmasi 2 hari kerja'
            );

            if ($this->db->transStatus()) {
                $this->db->transCommit();
                $closedCount++;
            } else {
                $this->db->transRollback();
            }
        }

        return $closedCount;
    }

    /**
     * @param array<string, mixed> $ticket
     */
    public function canViewTicket(array $ticket, int $userId, string $role): bool
    {
        $role = strtolower($role);
        if (in_array($role, ['admin', 'technician'], true)) {
            return true;
        }

        return (int) ($ticket['requester_id'] ?? 0) === $userId;
    }

    /**
     * @param array<int, UploadedFile> $files
     * @return array{ok: bool, message: string, items: array<int, array<string, mixed>>}
     */
    private function validateAttachmentFiles(array $files): array
    {
        $activeFiles = [];
        foreach ($files as $f) {
            if ($f instanceof UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE) {
                $activeFiles[] = $f;
            }
        }

        if (count($activeFiles) > self::MAX_ATTACHMENTS) {
            return [
                'ok'      => false,
                'message' => 'Maksimal lampiran adalah ' . self::MAX_ATTACHMENTS . ' foto per tiket.',
                'items'   => [],
            ];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $items = [];

        foreach ($activeFiles as $file) {
            if (!$file->isValid()) {
                return [
                    'ok'      => false,
                    'message' => 'File lampiran "' . esc((string) $file->getClientName()) . '" tidak valid atau gagal diunggah.',
                    'items'   => [],
                ];
            }

            $size = (int) $file->getSize();
            if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
                return [
                    'ok'      => false,
                    'message' => 'Ukuran foto "' . esc((string) $file->getClientName()) . '" melebihi batas maksimal 2 MB.',
                    'items'   => [],
                ];
            }

            $tempPath = $file->getTempName();
            $mime     = is_file($tempPath) ? (string) $finfo->file($tempPath) : (string) $file->getMimeType();
            if (!isset(self::ALLOWED_MIMES[$mime])) {
                return [
                    'ok'      => false,
                    'message' => 'Format foto "' . esc((string) $file->getClientName()) . '" tidak diizinkan. Gunakan JPG, JPEG, PNG, atau WEBP.',
                    'items'   => [],
                ];
            }

            $items[] = [
                'file' => $file,
                'mime' => $mime,
                'ext'  => self::ALLOWED_MIMES[$mime],
                'size' => $size,
            ];
        }

        return ['ok' => true, 'message' => 'OK', 'items' => $items];
    }

    private function generateTicketNumber(): string
    {
        $prefix = 'TKT-' . date('Ymd') . '-';
        $random = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $num    = $prefix . $random;

        while ($this->db->table('tickets')->where('ticket_number', $num)->get()->getRowArray() !== null) {
            $num = $prefix . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        }

        return $num;
    }

    private function sanitizeOriginalFilename(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($name)) ?? 'attachment';
        return substr($clean, 0, 150);
    }

    /**
     * @param array<int, string> $storedNames
     */
    private function cleanupFiles(string $dir, array $storedNames): void
    {
        foreach ($storedNames as $name) {
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
