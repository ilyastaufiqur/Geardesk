<?php

declare(strict_types=1);

namespace App\Controllers;

use Config\Database;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        $stats = [
            'open'           => 0,
            'in_progress'    => 0,
            'pending'        => 0,
            'resolved'       => 0,
            'closed'         => 0,
            'sla_breached'   => 0,
            'sla_at_risk'    => 0,
            'active_assets'  => 0,
            'maint_assets'   => 0,
            'queue_unclaimed' => 0,
            'my_assigned'    => 0,
        ];

        $ticketBase = $db->table('tickets');
        if ($role === 'employee') {
            $ticketBase->where('requester_id', $userId);
        }

        foreach (['open', 'in_progress', 'pending', 'resolved', 'closed'] as $st) {
            $q = clone $ticketBase;
            $stats[$st] = (int) $q->where('status', $st)->countAllResults();
        }

        if ($role === 'technician') {
            $stats['queue_unclaimed'] = (int) $db->table('tickets')
                ->where('status', 'open')
                ->where('current_assignee_id', null)
                ->countAllResults();
            $stats['my_assigned'] = (int) $db->table('tickets')
                ->where('current_assignee_id', $userId)
                ->whereIn('status', ['in_progress', 'pending'])
                ->countAllResults();
        }

        if ($db->tableExists('ticket_sla_tracking')) {
            $slaQ = $db->table('ticket_sla_tracking AS sla')
                ->join('tickets AS t', 't.id = sla.ticket_id', 'inner')
                ->whereNotIn('t.status', ['resolved', 'closed']);
            if ($role === 'employee') {
                $slaQ->where('t.requester_id', $userId);
            } elseif ($role === 'technician') {
                $slaQ->where('t.current_assignee_id', $userId);
            }

            $qB = clone $slaQ;
            $stats['sla_breached'] = (int) $qB->where('sla.resolution_status', 'breached')->countAllResults();
            $qR = clone $slaQ;
            $stats['sla_at_risk']  = (int) $qR->where('sla.resolution_status', 'at_risk')->countAllResults();
        }

        $topAssets = [];
        if ($role === 'admin' && $db->tableExists('assets')) {
            $stats['active_assets'] = (int) $db->table('assets')->where('deleted_at', null)->where('status', 'active')->countAllResults();
            $stats['maint_assets']  = (int) $db->table('assets')->where('deleted_at', null)->where('status', 'maintenance')->countAllResults();

            $topAssets = $db->table('assets AS a')
                ->select('a.id, a.asset_code, a.name, a.status, COUNT(t.id) AS ticket_count')
                ->join('tickets AS t', 't.asset_id = a.id', 'inner')
                ->where('a.deleted_at', null)
                ->groupBy('a.id')
                ->orderBy('ticket_count', 'DESC')
                ->limit(10)
                ->get()
                ->getResultArray();
        }

        $recentQ = $db->table('tickets AS t')
            ->select('t.id, t.ticket_number, t.subject, t.priority, t.status, t.created_at, a.asset_code, pic.name AS assignee_name')
            ->join('assets AS a', 'a.id = t.asset_id', 'left')
            ->join('users AS pic', 'pic.id = t.current_assignee_id', 'left');

        if ($role === 'employee') {
            $recentQ->where('t.requester_id', $userId);
        } elseif ($role === 'technician') {
            $recentQ->groupStart()
                ->where('t.current_assignee_id', $userId)
                ->orWhere('t.status', 'open')
                ->groupEnd();
        }

        $recentTickets = $recentQ->orderBy('t.updated_at', 'DESC')->limit(8)->get()->getResultArray();

        return view('dashboard/index', [
            'title'                        => 'Dashboard — GearDesk IT',
            'page_heading'                 => 'Dashboard Operasional',
            'role'                         => $role,
            'stats'                        => $stats,
            'topAssets'                    => $topAssets,
            'recentTickets'                => $recentTickets,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }
}
