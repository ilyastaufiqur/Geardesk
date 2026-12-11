<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

class ReportService
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Mengambil data Ticket Report sesuai filter dan batas hak akses role.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getTicketReport(array $filters, int $userId, string $role): array
    {
        $role = strtolower($role);

        $builder = $this->db->table('tickets AS t')
            ->select(
                't.id, t.ticket_number, t.subject, t.priority, t.status, t.location_snapshot_text, ' .
                    't.created_at, t.resolved_at, t.closed_at, ' .
                    'tc.name AS category_name, a.asset_code, a.name AS asset_name, ' .
                    'req.name AS requester_name, pic.name AS technician_name, ' .
                    'sla.response_status, sla.resolution_status, sla.resolution_elapsed_mins, sla.resolution_target_mins'
            )
            ->join('ticket_categories AS tc', 'tc.id = t.category_id', 'left')
            ->join('assets AS a', 'a.id = t.asset_id', 'left')
            ->join('users AS req', 'req.id = t.requester_id', 'left')
            ->join('users AS pic', 'pic.id = t.current_assignee_id', 'left')
            ->join('ticket_sla_tracking AS sla', 'sla.ticket_id = t.id', 'left');

        if ($role === 'employee') {
            $builder->where('t.requester_id', $userId);
        } elseif ($role === 'technician') {
            $builder->where('t.current_assignee_id', $userId);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('t.created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('t.created_at <=', $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['open', 'in_progress', 'pending', 'resolved', 'closed'], true)) {
            $builder->where('t.status', $filters['status']);
        }
        if (!empty($filters['priority']) && in_array($filters['priority'], ['critical', 'high', 'medium', 'low'], true)) {
            $builder->where('t.priority', $filters['priority']);
        }
        if (!empty($filters['category_id'])) {
            $builder->where('t.category_id', (int) $filters['category_id']);
        }
        if ($role === 'admin' && !empty($filters['technician_id'])) {
            $builder->where('t.current_assignee_id', (int) $filters['technician_id']);
        }
        if (!empty($filters['building_id'])) {
            $builder->where('t.snapshot_building_id', (int) $filters['building_id']);
        }
        if (!empty($filters['room_id'])) {
            $builder->where('t.snapshot_room_id', (int) $filters['room_id']);
        }

        return $builder->orderBy('t.created_at', 'DESC')->orderBy('t.id', 'DESC')->get()->getResultArray();
    }

    /**
     * Laporan performa teknisi: tiket ditangani, resolved, overdue/breached, rata-rata waktu respons/resolusi, & SLA compliance.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getTechnicianPerformanceReport(array $filters, int $userId, string $role): array
    {
        $role = strtolower($role);
        if ($role === 'employee') {
            return [];
        }

        $techBuilder = $this->db->table('users AS u')
            ->select('u.id, u.name, u.email')
            ->join('roles AS r', 'r.id = u.role_id', 'inner')
            ->where('LOWER(r.slug)', 'technician')
            ->where('u.deleted_at', null);

        if ($role === 'technician') {
            $techBuilder->where('u.id', $userId);
        } elseif (!empty($filters['technician_id'])) {
            $techBuilder->where('u.id', (int) $filters['technician_id']);
        }

        $technicians = $techBuilder->orderBy('u.name', 'ASC')->get()->getResultArray();
        $rows        = [];

        foreach ($technicians as $tech) {
            $tid = (int) $tech['id'];
            $q   = $this->db->table('tickets AS t')
                ->select('t.id, t.status, sla.response_elapsed_minutes, sla.resolution_elapsed_mins, sla.resolution_status')
                ->join('ticket_sla_tracking AS sla', 'sla.ticket_id = t.id', 'left')
                ->where('t.current_assignee_id', $tid);

            if (!empty($filters['date_from'])) {
                $q->where('t.created_at >=', $filters['date_from'] . ' 00:00:00');
            }
            if (!empty($filters['date_to'])) {
                $q->where('t.created_at <=', $filters['date_to'] . ' 23:59:59');
            }

            $list = $q->get()->getResultArray();

            $handled  = count($list);
            $resolved = 0;
            $breached = 0;
            $metCount = 0;
            $respSum  = 0;
            $resSum   = 0;

            foreach ($list as $item) {
                $st = strtolower((string) ($item['status'] ?? ''));
                if (in_array($st, ['resolved', 'closed'], true)) {
                    $resolved++;
                }
                $slaSt = strtolower((string) ($item['resolution_status'] ?? 'on_track'));
                if ($slaSt === 'breached') {
                    $breached++;
                }
                if ($slaSt === 'met') {
                    $metCount++;
                }
                $respSum += (int) ($item['response_elapsed_minutes'] ?? 0);
                $resSum  += (int) ($item['resolution_elapsed_mins'] ?? 0);
            }

            $compliance = $resolved > 0 ? round(($metCount / $resolved) * 100, 1) : 100.0;

            $rows[] = [
                'technician_id'       => $tid,
                'technician_name'     => $tech['name'],
                'handled_count'       => $handled,
                'resolved_count'      => $resolved,
                'breached_count'      => $breached,
                'avg_response_mins'   => $handled > 0 ? round($respSum / $handled, 1) : 0.0,
                'avg_resolution_mins' => $resolved > 0 ? round($resSum / $resolved, 1) : 0.0,
                'sla_compliance_pct'  => $compliance,
            ];
        }

        return $rows;
    }

    /**
     * Laporan aset: frekuensi tiket, gangguan berulang, dan rekomendasi penggantian (Admin).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAssetReport(array $filters, string $role): array
    {
        if (strtolower($role) !== 'admin') {
            return [];
        }

        $builder = $this->db->table('assets AS a')
            ->select(
                'a.id, a.asset_code, a.name, a.condition, a.status, ' .
                    'ac.name AS category_name, r.name AS room_name, b.name AS building_name, ' .
                    'COUNT(t.id) AS ticket_count'
            )
            ->join('asset_categories AS ac', 'ac.id = a.category_id', 'left')
            ->join('rooms AS r', 'r.id = a.room_id', 'left')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->join('tickets AS t', 't.asset_id = a.id', 'left')
            ->where('a.deleted_at', null)
            ->groupBy('a.id');

        if (!empty($filters['building_id'])) {
            $builder->where('b.id', (int) $filters['building_id']);
        }
        if (!empty($filters['room_id'])) {
            $builder->where('r.id', (int) $filters['room_id']);
        }

        $rows = $builder->orderBy('ticket_count', 'DESC')->orderBy('a.asset_code', 'ASC')->get()->getResultArray();

        foreach ($rows as &$row) {
            $cnt  = (int) ($row['ticket_count'] ?? 0);
            $cond = strtolower((string) ($row['condition'] ?? 'good'));
            if ($cnt >= 3 || $cond === 'damaged') {
                $row['recommendation'] = 'Gangguan Berulang — Evaluasi / Rekomendasi Penggantian';
            } elseif ($cnt >= 2 || $cond === 'poor') {
                $row['recommendation'] = 'Perlu Inspeksi Preventif';
            } else {
                $row['recommendation'] = 'Normal';
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Laporan audit trail (Admin only, PRD Bab 11.4).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAuditReport(array $filters, string $role): array
    {
        if (strtolower($role) !== 'admin' || !$this->db->tableExists('activity_logs')) {
            return [];
        }

        $builder = $this->db->table('activity_logs AS al')
            ->select('al.*, u.name AS actor_name, u.email AS actor_email')
            ->join('users AS u', 'u.id = al.actor_user_id', 'left');

        if (!empty($filters['date_from'])) {
            $builder->where('al.created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('al.created_at <=', $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['actor_id'])) {
            $builder->where('al.actor_user_id', (int) $filters['actor_id']);
        }
        if (!empty($filters['action'])) {
            $builder->like('al.action', (string) $filters['action']);
        }
        if (!empty($filters['entity_type'])) {
            $builder->where('al.entity_type', (string) $filters['entity_type']);
        }

        return $builder->orderBy('al.created_at', 'DESC')->orderBy('al.id', 'DESC')->limit(500)->get()->getResultArray();
    }
}
