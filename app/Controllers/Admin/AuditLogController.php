<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class AuditLogController extends BaseController
{
    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $dateFrom   = trim((string) ($this->request->getGet('date_from') ?? date('Y-m-01')));
        $dateTo     = trim((string) ($this->request->getGet('date_to') ?? date('Y-m-d')));
        $actorId    = (int) ($this->request->getGet('actor_id') ?? 0);
        $action     = trim((string) ($this->request->getGet('action') ?? ''));
        $entityType = trim((string) ($this->request->getGet('entity_type') ?? ''));
        $q          = trim((string) ($this->request->getGet('q') ?? ''));

        $logs        = [];
        $entityTypes = [];
        if ($db->tableExists('activity_logs')) {
            $builder = $db->table('activity_logs AS al')
                ->select('al.*, u.name AS actor_name, u.email AS actor_email')
                ->join('users AS u', 'u.id = al.actor_user_id', 'left');

            if ($dateFrom !== '') {
                $builder->where('al.created_at >=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '') {
                $builder->where('al.created_at <=', $dateTo . ' 23:59:59');
            }
            if ($actorId > 0) {
                $builder->where('al.actor_user_id', $actorId);
            }
            if ($action !== '') {
                $builder->like('al.action', $action);
            }
            if ($entityType !== '') {
                $builder->where('al.entity_type', $entityType);
            }
            if ($q !== '') {
                $builder->groupStart()
                    ->like('al.entity_id', $q)
                    ->orLike('al.reason', $q)
                    ->orLike('u.name', $q)
                    ->groupEnd();
            }

            $logs = $builder->orderBy('al.created_at', 'DESC')->orderBy('al.id', 'DESC')->limit(200)->get()->getResultArray();

            $entityTypes = $db->table('activity_logs')
                ->select('entity_type')
                ->distinct()
                ->orderBy('entity_type', 'ASC')
                ->get()
                ->getResultArray();
        }

        $actors = $db->tableExists('users')
            ? $db->table('users')->select('id, name, email')->orderBy('name', 'ASC')->get()->getResultArray()
            : [];

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('admin/audit_logs/index', [
            'title'                        => 'Audit Trail Sistem — GearDesk IT',
            'page_heading'                 => 'Jejak Audit & Riwayat Sistem',
            'logs'                         => $logs,
            'actors'                       => $actors,
            'entityTypes'                  => $entityTypes,
            'filters'                      => [
                'date_from'   => $dateFrom,
                'date_to'     => $dateTo,
                'actor_id'    => $actorId,
                'action'      => $action,
                'entity_type' => $entityType,
                'q'           => $q,
            ],
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }
}
