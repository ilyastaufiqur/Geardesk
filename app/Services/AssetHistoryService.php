<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

class AssetHistoryService
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Memindahkan ruangan aset secara atomik dan mencatat histori lokasi.
     *
     * @return array{ok: bool, message: string, from_room_id: ?int, to_room_id: ?int}
     */
    public function moveRoom(
        int $assetId,
        ?int $toRoomId,
        ?int $actorId,
        ?string $reason = null,
        ?string $movedAt = null
    ): array {
        $asset = $this->db->table('assets')
            ->where('id', $assetId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($asset === null) {
            return [
                'ok'           => false,
                'message'      => 'Aset tidak ditemukan atau sudah diarsipkan.',
                'from_room_id' => null,
                'to_room_id'   => $toRoomId,
            ];
        }

        if ($toRoomId !== null) {
            $room = $this->db->table('rooms')
                ->where('id', $toRoomId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if ($room === null) {
                return [
                    'ok'           => false,
                    'message'      => 'Ruangan tujuan tidak ditemukan atau sudah diarsipkan.',
                    'from_room_id' => $asset['room_id'] !== null ? (int) $asset['room_id'] : null,
                    'to_room_id'   => $toRoomId,
                ];
            }
        }

        $fromRoomId = $asset['room_id'] !== null ? (int) $asset['room_id'] : null;
        if ($fromRoomId === $toRoomId) {
            return [
                'ok'           => false,
                'message'      => 'Ruangan tujuan sama dengan ruangan aset saat ini.',
                'from_room_id' => $fromRoomId,
                'to_room_id'   => $toRoomId,
            ];
        }

        $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : 'Perpindahan lokasi aset';
        $timestamp   = $movedAt ?? date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->table('assets')
            ->where('id', $assetId)
            ->update([
                'room_id'    => $toRoomId,
                'updated_at' => $timestamp,
            ]);

        $this->db->table('asset_location_histories')->insert([
            'asset_id'     => $assetId,
            'from_room_id' => $fromRoomId,
            'to_room_id'   => $toRoomId,
            'actor_id'     => $actorId,
            'reason'       => $cleanReason,
            'moved_at'     => $timestamp,
            'created_at'   => $timestamp,
        ]);
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return [
                'ok'           => false,
                'message'      => 'Gagal mencatat perpindahan ruangan aset.',
                'from_room_id' => $fromRoomId,
                'to_room_id'   => $toRoomId,
            ];
        }

        return [
            'ok'           => true,
            'message'      => 'Ruangan aset berhasil dipindahkan dan tercatat di histori lokasi.',
            'from_room_id' => $fromRoomId,
            'to_room_id'   => $toRoomId,
        ];
    }

    /**
     * Mengambil histori perpindahan ruangan untuk sebuah aset.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLocationHistories(int $assetId): array
    {
        return $this->db->table('asset_location_histories AS h')
            ->select(
                'h.*, ' .
                    'fr.code AS from_room_code, fr.name AS from_room_name, ff.name AS from_floor_name, fb.name AS from_building_name, ' .
                    'tr.code AS to_room_code, tr.name AS to_room_name, tf.name AS to_floor_name, tb.name AS to_building_name, ' .
                    'u.name AS actor_name'
            )
            ->join('rooms AS fr', 'fr.id = h.from_room_id', 'left')
            ->join('floors AS ff', 'ff.id = fr.floor_id', 'left')
            ->join('buildings AS fb', 'fb.id = ff.building_id', 'left')
            ->join('rooms AS tr', 'tr.id = h.to_room_id', 'left')
            ->join('floors AS tf', 'tf.id = tr.floor_id', 'left')
            ->join('buildings AS tb', 'tb.id = tf.building_id', 'left')
            ->join('users AS u', 'u.id = h.actor_id', 'left')
            ->where('h.asset_id', $assetId)
            ->orderBy('h.moved_at', 'DESC')
            ->orderBy('h.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Mengambil histori perbaikan aset dari tiket yang berstatus resolved atau closed.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRepairHistories(int $assetId): array
    {
        if (!$this->db->tableExists('tickets')) {
            return [];
        }

        $builder = $this->db->table('tickets AS t')
            ->select(
                't.id, t.ticket_number, t.subject, t.priority, t.status, ' .
                    't.location_snapshot_text, t.resolved_at, t.created_at, ' .
                    'tc.name AS category_name, u.name AS requester_name'
            )
            ->join('ticket_categories AS tc', 'tc.id = t.category_id', 'left')
            ->join('users AS u', 'u.id = t.requester_id', 'left')
            ->where('t.asset_id', $assetId)
            ->whereIn('t.status', ['resolved', 'closed']);

        if ($this->db->tableExists('ticket_resolutions')) {
            $builder->select('r.episode_number, r.diagnosis, r.action_taken, r.solution, pic.name AS resolved_by_name')
                ->join('ticket_resolutions AS r', 'r.ticket_id = t.id', 'left')
                ->join('users AS pic', 'pic.id = r.resolved_by', 'left')
                ->orderBy('t.resolved_at', 'DESC')
                ->orderBy('r.episode_number', 'DESC');
        } else {
            $builder->orderBy('t.resolved_at', 'DESC')
                ->orderBy('t.id', 'DESC');
        }

        return $builder->get()->getResultArray();
    }
}
