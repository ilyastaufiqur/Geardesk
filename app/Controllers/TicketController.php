<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AssignmentService;
use App\Services\QrCodeService;
use App\Services\SlaCalculatorService;
use App\Services\TicketService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class TicketController extends BaseController
{
    private TicketService $ticketService;
    private QrCodeService $qrService;
    private AssignmentService $assignmentService;
    private SlaCalculatorService $slaService;

    public function __construct()
    {
        $this->ticketService     = new TicketService();
        $this->qrService         = new QrCodeService();
        $this->assignmentService = new AssignmentService();
        $this->slaService        = new SlaCalculatorService();
    }

    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));

        $status     = strtolower(trim((string) ($this->request->getGet('status') ?? '')));
        $priority   = strtolower(trim((string) ($this->request->getGet('priority') ?? '')));
        $categoryId = (int) ($this->request->getGet('category_id') ?? 0);
        $q          = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('tickets AS t')
            ->select(
                't.*, tc.name AS category_name, a.asset_code, a.name AS asset_name, ' .
                    'req.name AS requester_name, pic.name AS assignee_name'
            )
            ->join('ticket_categories AS tc', 'tc.id = t.category_id', 'left')
            ->join('assets AS a', 'a.id = t.asset_id', 'left')
            ->join('users AS req', 'req.id = t.requester_id', 'left')
            ->join('users AS pic', 'pic.id = t.current_assignee_id', 'left');

        if ($role === 'employee') {
            $builder->where('t.requester_id', $userId);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('t.ticket_number', $q)
                ->orLike('t.subject', $q)
                ->orLike('a.asset_code', $q)
                ->groupEnd();
        }

        if (in_array($status, ['open', 'in_progress', 'pending', 'resolved', 'closed'], true)) {
            $builder->where('t.status', $status);
        }

        if (in_array($priority, ['critical', 'high', 'medium', 'low'], true)) {
            $builder->where('t.priority', $priority);
        }

        if ($categoryId > 0) {
            $builder->where('t.category_id', $categoryId);
        }

        $tickets    = $builder->orderBy('t.created_at', 'DESC')->orderBy('t.id', 'DESC')->get()->getResultArray();
        $categories = $db->table('ticket_categories')->where('deleted_at', null)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('tickets/index', [
            'title'                        => ($role === 'employee' ? 'Tiket Saya' : 'Antrean Tiket') . ' — GearDesk IT',
            'page_heading'                 => $role === 'employee' ? 'Daftar Tiket Saya' : 'Antrean & Daftar Tiket',
            'tickets'                      => $tickets,
            'categories'                   => $categories,
            'role'                         => $role,
            'user_id'                      => $userId,
            'filters'                      => [
                'status'      => $status,
                'priority'    => $priority,
                'category_id' => $categoryId,
                'q'           => $q,
            ],
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function create(): string|RedirectResponse
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $assetCode  = strtoupper(trim((string) ($this->request->getGet('asset_code') ?? '')));
        $assetInfo  = null;
        $assetError = null;

        if ($assetCode !== '') {
            $check = $this->qrService->resolveAndValidateAsset($assetCode);
            if ($check['eligible']) {
                $assetInfo = $check['asset'];
            } else {
                $assetError = $check['reason'];
                $assetCode  = '';
            }
        }

        $categories = $db->table('ticket_categories')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $rooms = $db->table('rooms AS r')
            ->select('r.id, r.code, r.name, f.name AS floor_name, b.name AS building_name')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.is_active', 1)
            ->orderBy('b.name', 'ASC')
            ->orderBy('f.level_order', 'ASC')
            ->orderBy('r.name', 'ASC')
            ->get()
            ->getResultArray();

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        $role          = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $requesterList = [];
        if ($role === 'admin') {
            $requesterList = $db->table('users')
                ->select('id, name, email, employee_no, department_id')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->orderBy('name', 'ASC')
                ->get()
                ->getResultArray();
        }

        $activeAssets = $db->table('assets AS a')
            ->select('a.asset_code, a.name, r.name AS room_name, b.name AS building_name')
            ->join('rooms AS r', 'r.id = a.room_id', 'left')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('a.deleted_at', null)
            ->where('a.status', 'active')
            ->orderBy('a.asset_code', 'ASC')
            ->limit(500)
            ->get()
            ->getResultArray();

        return view('tickets/create', [
            'title'                        => 'Buat Tiket Baru — GearDesk IT',
            'page_heading'                 => 'Buat Tiket Gangguan / Dukungan IT',
            'categories'                   => $categories,
            'rooms'                        => $rooms,
            'active_assets'                => $activeAssets,
            'asset_code'                   => $assetCode,
            'asset_info'                   => $assetInfo,
            'asset_error'                  => $assetError,
            'role'                         => $role,
            'requester_list'               => $requesterList,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function store(): RedirectResponse
    {
        if (!$this->validate([
            'category_id'     => 'required|integer|is_not_unique[ticket_categories.id]',
            'subject'         => 'required|min_length[4]|max_length[200]',
            'description'     => 'required|min_length[8]|max_length[5000]',
            'asset_code'      => 'permit_empty|max_length[60]',
            'room_id'         => 'permit_empty|integer',
            'manual_location' => 'permit_empty|max_length[200]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $session = session();
        $userId  = (int) ($session->get('user_id') ?? 0);
        $deptId  = $session->get('department_id') !== null ? (int) $session->get('department_id') : null;
        $role    = strtolower((string) ($session->get('user_role') ?? 'employee'));

        $targetRequesterId = $userId;
        $onBehalfId        = (int) ($this->request->getPost('requester_id') ?? 0);
        if ($role === 'admin' && $onBehalfId > 0 && $onBehalfId !== $userId) {
            $targetUser = Database::connect()->table('users')
                ->select('id, department_id')
                ->where('id', $onBehalfId)
                ->where('is_active', 1)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($targetUser === null) {
                return redirect()->back()->withInput()->with('error', 'Pengguna pelapor yang dipilih tidak valid atau tidak aktif.');
            }
            $targetRequesterId = (int) $targetUser['id'];
            $deptId            = $targetUser['department_id'] !== null ? (int) $targetUser['department_id'] : null;
        }

        /** @var array<int, UploadedFile> $files */
        $files = $this->request->getFileMultiple('attachments') ?? [];

        $result = $this->ticketService->createTicket(
            $targetRequesterId,
            $deptId,
            [
                'category_id'     => $this->request->getPost('category_id'),
                'subject'         => $this->request->getPost('subject'),
                'description'     => $this->request->getPost('description'),
                'asset_code'      => $this->request->getPost('asset_code'),
                'room_id'         => $this->request->getPost('room_id'),
                'manual_location' => $this->request->getPost('manual_location'),
            ],
            $files
        );

        if (!$result['ok'] || $result['ticket_id'] === null) {
            return redirect()->back()->withInput()->with('error', $result['message']);
        }

        return redirect()->to(site_url('tickets/' . (int) $result['ticket_id']))->with('success', $result['message']);
    }

    public function show(int $id): string|RedirectResponse
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));

        $ticket = $db->table('tickets AS t')
            ->select(
                't.*, tc.name AS category_name, a.asset_code, a.name AS asset_name, a.status AS asset_status, ' .
                    'req.name AS requester_name, req.email AS requester_email, ' .
                    'pic.name AS assignee_name, pic.email AS assignee_email'
            )
            ->join('ticket_categories AS tc', 'tc.id = t.category_id', 'left')
            ->join('assets AS a', 'a.id = t.asset_id', 'left')
            ->join('users AS req', 'req.id = t.requester_id', 'left')
            ->join('users AS pic', 'pic.id = t.current_assignee_id', 'left')
            ->where('t.id', $id)
            ->get()
            ->getRowArray();

        if ($ticket === null) {
            return redirect()->to(site_url('tickets'))->with('error', 'Tiket tidak ditemukan.');
        }

        if (!$this->ticketService->canViewTicket($ticket, $userId, $role)) {
            return redirect()->to(site_url('tickets'))->with('error', 'Anda tidak memiliki izin untuk melihat tiket ini.');
        }

        $comments = $db->table('ticket_comments AS c')
            ->select('c.*, u.name AS author_name, r.slug AS author_role')
            ->join('users AS u', 'u.id = c.user_id', 'left')
            ->join('roles AS r', 'r.id = u.role_id', 'left')
            ->where('c.ticket_id', $id)
            ->orderBy('c.created_at', 'ASC')
            ->orderBy('c.id', 'ASC')
            ->get()
            ->getResultArray();

        $attachments = $db->table('ticket_attachments')
            ->where('ticket_id', $id)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $resolutions = $db->tableExists('ticket_resolutions')
            ? $db->table('ticket_resolutions AS tr')
            ->select('tr.*, u.name AS resolver_name')
            ->join('users AS u', 'u.id = tr.resolved_by', 'left')
            ->where('tr.ticket_id', $id)
            ->orderBy('tr.episode_number', 'ASC')
            ->get()
            ->getResultArray()
            : [];

        $statusHistories = $db->table('ticket_status_histories AS sh')
            ->select('sh.*, u.name AS actor_name')
            ->join('users AS u', 'u.id = sh.actor_id', 'left')
            ->where('sh.ticket_id', $id)
            ->orderBy('sh.created_at', 'DESC')
            ->orderBy('sh.id', 'DESC')
            ->get()
            ->getResultArray();

        $priorityHistories = $db->table('ticket_priority_histories AS ph')
            ->select('ph.*, u.name AS actor_name')
            ->join('users AS u', 'u.id = ph.actor_id', 'left')
            ->where('ph.ticket_id', $id)
            ->orderBy('ph.created_at', 'DESC')
            ->orderBy('ph.id', 'DESC')
            ->get()
            ->getResultArray();

        $assignmentHistories = $this->assignmentService->getAssignmentHistories($id);
        $technicians         = in_array($role, ['admin', 'technician'], true)
            ? $this->assignmentService->getActiveTechnicians()
            : [];
        $slaSummary = $this->slaService->evaluateTicketSla($id);

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('tickets/show', [
            'title'                        => (string) $ticket['ticket_number'] . ' — GearDesk IT',
            'page_heading'                 => 'Detail Tiket ' . (string) $ticket['ticket_number'],
            'ticket'                       => $ticket,
            'comments'                     => $comments,
            'attachments'                  => $attachments,
            'resolutions'                  => $resolutions,
            'statusHistories'              => $statusHistories,
            'priorityHistories'            => $priorityHistories,
            'assignmentHistories'          => $assignmentHistories,
            'technicians'                  => $technicians,
            'slaSummary'                   => $slaSummary,
            'role'                         => $role,
            'user_id'                      => $userId,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function selfAssign(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->assignmentService->selfAssign($id, $userId, $role);

        $target = $this->request->getPost('redirect_to') === 'index'
            ? site_url('tickets')
            : site_url('tickets/' . $id);

        return redirect()->to($target)
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function assign(int $id): RedirectResponse
    {
        $userId       = (int) (session()->get('user_id') ?? 0);
        $role         = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $technicianId = (int) ($this->request->getPost('technician_id') ?? 0);
        $res          = $this->assignmentService->assignByAdmin($id, $userId, $role, $technicianId);

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function transfer(int $id): RedirectResponse
    {
        $userId         = (int) (session()->get('user_id') ?? 0);
        $role           = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $toTechnicianId = (int) ($this->request->getPost('to_technician_id') ?? 0);
        $reason         = (string) ($this->request->getPost('reason') ?? '');
        $res            = $this->assignmentService->transfer($id, $userId, $role, $toTechnicianId, $reason);

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function comment(int $id): RedirectResponse
    {
        if (!$this->validate(['body' => 'required|min_length[1]|max_length[3000]'])) {
            return redirect()->back()->withInput()->with('error', 'Komentar tidak boleh kosong.');
        }

        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->addComment($id, $userId, $role, (string) $this->request->getPost('body'));

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updatePriority(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->changePriority(
            $id,
            $userId,
            $role,
            (string) $this->request->getPost('priority'),
            (string) $this->request->getPost('reason')
        );

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function pending(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->markPending(
            $id,
            $userId,
            $role,
            (string) $this->request->getPost('reason')
        );

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function resume(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->resumeFromPending($id, $userId, $role);

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function resolve(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->resolveTicket(
            $id,
            $userId,
            $role,
            (string) $this->request->getPost('diagnosis'),
            (string) $this->request->getPost('action_taken'),
            (string) $this->request->getPost('solution')
        );

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function confirm(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->confirmResolved($id, $userId, $role);

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function reopen(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $role   = strtolower((string) (session()->get('user_role') ?? 'employee'));
        $res    = $this->ticketService->reopenTicket(
            $id,
            $userId,
            $role,
            (string) $this->request->getPost('reason')
        );

        return redirect()->to(site_url('tickets/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
