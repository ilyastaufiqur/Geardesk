<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AssetHistoryService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class AssetController extends BaseController
{
    private AssetHistoryService $historyService;

    public function __construct()
    {
        $this->historyService = new AssetHistoryService();
    }

    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $search     = trim((string) ($this->request->getGet('q') ?? ''));
        $status     = strtolower(trim((string) ($this->request->getGet('status') ?? '')));
        $categoryId = (int) ($this->request->getGet('category_id') ?? 0);

        $builder = $db->table('assets AS a')
            ->select(
                'a.*, ac.name AS category_name, ac.code AS category_code, ' .
                    'd.name AS department_name, r.code AS room_code, r.name AS room_name, ' .
                    'f.name AS floor_name, b.name AS building_name'
            )
            ->join('asset_categories AS ac', 'ac.id = a.category_id', 'left')
            ->join('departments AS d', 'd.id = a.department_id', 'left')
            ->join('rooms AS r', 'r.id = a.room_id', 'left')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('a.deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('a.asset_code', $search)
                ->orLike('a.name', $search)
                ->orLike('a.serial_number', $search)
                ->orLike('a.brand', $search)
                ->orLike('a.model', $search)
                ->groupEnd();
        }

        if (in_array($status, ['active', 'maintenance', 'inactive', 'disposed'], true)) {
            $builder->where('a.status', $status);
        }

        if ($categoryId > 0) {
            $builder->where('a.category_id', $categoryId);
        }

        $assets = $builder->orderBy('a.id', 'DESC')->get()->getResultArray();

        $categories  = $db->table('asset_categories')->where('deleted_at', null)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        $departments = $db->table('departments')->where('deleted_at', null)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        $rooms       = $db->table('rooms AS r')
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

        return view('admin/assets/index', [
            'title'                        => 'Master Aset — GearDesk IT Helpdesk',
            'page_heading'                 => 'Master Aset IT',
            'assets'                       => $assets,
            'categories'                   => $categories,
            'departments'                  => $departments,
            'rooms'                        => $rooms,
            'filters'                      => [
                'q'           => $search,
                'status'      => $status,
                'category_id' => $categoryId,
            ],
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function store(): RedirectResponse
    {
        if (!$this->validate([
            'asset_code'           => 'required|min_length[2]|max_length[60]',
            'name'                 => 'required|min_length[2]|max_length[160]',
            'category_id'          => 'required|integer|is_not_unique[asset_categories.id]',
            'brand'                => 'permit_empty|max_length[100]',
            'model'                => 'permit_empty|max_length[100]',
            'serial_number'        => 'permit_empty|max_length[120]',
            'purchase_date'        => 'permit_empty|valid_date',
            'warranty_expiry_date' => 'permit_empty|valid_date',
            'condition'            => 'required|in_list[good,fair,poor,damaged]',
            'status'               => 'required|in_list[active,maintenance,inactive,disposed]',
            'room_id'              => 'permit_empty|integer',
            'department_id'        => 'permit_empty|integer',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db        = Database::connect();
        $assetCode = strtoupper(trim((string) $this->request->getPost('asset_code')));

        if ($db->table('assets')->where('asset_code', $assetCode)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode aset sudah terdaftar.');
        }

        $roomId = $this->request->getPost('room_id') !== '' && $this->request->getPost('room_id') !== null
            ? (int) $this->request->getPost('room_id')
            : null;
        $deptId = $this->request->getPost('department_id') !== '' && $this->request->getPost('department_id') !== null
            ? (int) $this->request->getPost('department_id')
            : null;

        $now     = date('Y-m-d H:i:s');
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $payload = [
            'asset_code'           => $assetCode,
            'name'                 => trim((string) $this->request->getPost('name')),
            'category_id'          => (int) $this->request->getPost('category_id'),
            'brand'                => $this->nullableTrim((string) $this->request->getPost('brand')),
            'model'                => $this->nullableTrim((string) $this->request->getPost('model')),
            'serial_number'        => $this->nullableTrim((string) $this->request->getPost('serial_number')),
            'purchase_date'        => $this->nullableTrim((string) $this->request->getPost('purchase_date')),
            'warranty_expiry_date' => $this->nullableTrim((string) $this->request->getPost('warranty_expiry_date')),
            'condition'            => (string) $this->request->getPost('condition'),
            'status'               => (string) $this->request->getPost('status'),
            'room_id'              => $roomId,
            'department_id'        => $deptId,
            'description'          => $this->nullableTrim((string) $this->request->getPost('description')),
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        $db->transStart();
        $db->table('assets')->insert($payload);
        $newId = (int) $db->insertID();

        if ($roomId !== null) {
            $db->table('asset_location_histories')->insert([
                'asset_id'     => $newId,
                'from_room_id' => null,
                'to_room_id'   => $roomId,
                'actor_id'     => $actorId,
                'reason'       => 'Penempatan awal aset saat pendaftaran',
                'moved_at'     => $now,
                'created_at'   => $now,
            ]);
        }

        $this->recordAuditLog(
            $actorId,
            'asset.created',
            'assets',
            (string) $newId,
            null,
            ['asset_code' => $assetCode, 'name' => $payload['name'], 'status' => $payload['status'], 'room_id' => $roomId, 'department_id' => $deptId]
        );
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan master aset.');
        }

        return redirect()->to(site_url('admin/assets'))->with('success', 'Aset ' . $assetCode . ' berhasil ditambahkan.');
    }

    public function show(int $id): string|RedirectResponse
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $asset = $db->table('assets AS a')
            ->select(
                'a.*, ac.name AS category_name, ac.code AS category_code, ' .
                    'd.name AS department_name, d.code AS department_code, ' .
                    'r.code AS room_code, r.name AS room_name, ' .
                    'f.name AS floor_name, b.name AS building_name, b.address AS building_address'
            )
            ->join('asset_categories AS ac', 'ac.id = a.category_id', 'left')
            ->join('departments AS d', 'd.id = a.department_id', 'left')
            ->join('rooms AS r', 'r.id = a.room_id', 'left')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('a.id', $id)
            ->where('a.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($asset === null) {
            return redirect()->to(site_url('admin/assets'))->with('error', 'Data aset tidak ditemukan atau sudah diarsipkan.');
        }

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

        $locationHistories = $this->historyService->getLocationHistories($id);
        $repairHistories   = $this->historyService->getRepairHistories($id);

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('admin/assets/show', [
            'title'                        => 'Detail Aset ' . (string) $asset['asset_code'] . ' — GearDesk IT',
            'page_heading'                 => 'Detail Aset & Riwayat',
            'asset'                        => $asset,
            'rooms'                        => $rooms,
            'locationHistories'            => $locationHistories,
            'repairHistories'              => $repairHistories,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $db    = Database::connect();
        $asset = $db->table('assets')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($asset === null) {
            return redirect()->to(site_url('admin/assets'))->with('error', 'Data aset tidak ditemukan.');
        }

        if (!$this->validate([
            'asset_code'           => 'required|min_length[2]|max_length[60]',
            'name'                 => 'required|min_length[2]|max_length[160]',
            'category_id'          => 'required|integer|is_not_unique[asset_categories.id]',
            'brand'                => 'permit_empty|max_length[100]',
            'model'                => 'permit_empty|max_length[100]',
            'serial_number'        => 'permit_empty|max_length[120]',
            'purchase_date'        => 'permit_empty|valid_date',
            'warranty_expiry_date' => 'permit_empty|valid_date',
            'condition'            => 'required|in_list[good,fair,poor,damaged]',
            'status'               => 'required|in_list[active,maintenance,inactive,disposed]',
            'department_id'        => 'permit_empty|integer',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $assetCode = strtoupper(trim((string) $this->request->getPost('asset_code')));
        if ($db->table('assets')->where('asset_code', $assetCode)->where('id !=', $id)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode aset sudah digunakan aset lain.');
        }

        $deptId  = $this->request->getPost('department_id') !== '' && $this->request->getPost('department_id') !== null
            ? (int) $this->request->getPost('department_id')
            : null;
        $now     = date('Y-m-d H:i:s');
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $updateData = [
            'asset_code'           => $assetCode,
            'name'                 => trim((string) $this->request->getPost('name')),
            'category_id'          => (int) $this->request->getPost('category_id'),
            'brand'                => $this->nullableTrim((string) $this->request->getPost('brand')),
            'model'                => $this->nullableTrim((string) $this->request->getPost('model')),
            'serial_number'        => $this->nullableTrim((string) $this->request->getPost('serial_number')),
            'purchase_date'        => $this->nullableTrim((string) $this->request->getPost('purchase_date')),
            'warranty_expiry_date' => $this->nullableTrim((string) $this->request->getPost('warranty_expiry_date')),
            'condition'            => (string) $this->request->getPost('condition'),
            'status'               => (string) $this->request->getPost('status'),
            'department_id'        => $deptId,
            'description'          => $this->nullableTrim((string) $this->request->getPost('description')),
            'updated_at'           => $now,
        ];

        $before = [
            'asset_code'    => $asset['asset_code'],
            'name'          => $asset['name'],
            'category_id'   => (int) $asset['category_id'],
            'condition'     => $asset['condition'],
            'status'        => $asset['status'],
            'department_id' => $asset['department_id'] !== null ? (int) $asset['department_id'] : null,
        ];

        $after = [
            'asset_code'    => $updateData['asset_code'],
            'name'          => $updateData['name'],
            'category_id'   => $updateData['category_id'],
            'condition'     => $updateData['condition'],
            'status'        => $updateData['status'],
            'department_id' => $updateData['department_id'],
        ];

        $db->transStart();
        $db->table('assets')->where('id', $id)->update($updateData);
        $this->recordAuditLog($actorId, 'asset.updated', 'assets', (string) $id, $before, $after);
        $db->transComplete();

        return redirect()->to(site_url('admin/assets/' . $id))->with('success', 'Data aset berhasil diperbarui.');
    }

    public function moveRoom(int $id): RedirectResponse
    {
        if (!$this->validate([
            'to_room_id' => 'permit_empty|integer',
            'reason'     => 'required|min_length[3]|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $toRoomRaw = trim((string) $this->request->getPost('to_room_id'));
        $toRoomId  = $toRoomRaw !== '' ? (int) $toRoomRaw : null;
        $reason    = trim((string) $this->request->getPost('reason'));
        $actorId   = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $result = $this->historyService->moveRoom($id, $toRoomId, $actorId, $reason);
        if (!$result['ok']) {
            return redirect()->back()->withInput()->with('error', $result['message']);
        }

        $this->recordAuditLog(
            $actorId,
            'asset.room_moved',
            'assets',
            (string) $id,
            ['room_id' => $result['from_room_id']],
            ['room_id' => $result['to_room_id'], 'reason' => $reason]
        );

        return redirect()->to(site_url('admin/assets/' . $id))->with('success', $result['message']);
    }

    public function archive(int $id): RedirectResponse
    {
        $db    = Database::connect();
        $asset = $db->table('assets')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($asset === null) {
            return redirect()->to(site_url('admin/assets'))->with('error', 'Data aset tidak ditemukan.');
        }

        $now     = date('Y-m-d H:i:s');
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $db->transStart();
        $db->table('assets')->where('id', $id)->update([
            'status'     => 'inactive',
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            $actorId,
            'asset.archived',
            'assets',
            (string) $id,
            ['status' => $asset['status'], 'deleted_at' => null],
            ['status' => 'inactive', 'deleted_at' => $now]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/assets'))->with('success', 'Aset berhasil diarsipkan.');
    }

    private function nullableTrim(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function recordAuditLog(
        ?int $actorUserId,
        string $action,
        string $entityType,
        ?string $entityId,
        ?array $beforePayload = null,
        ?array $afterPayload = null
    ): void {
        try {
            Database::connect()->table('activity_logs')->insert([
                'actor_user_id'  => $actorUserId,
                'action'         => $action,
                'entity_type'    => $entityType,
                'entity_id'      => $entityId,
                'before_payload' => $beforePayload !== null ? json_encode($beforePayload, JSON_UNESCAPED_UNICODE) : null,
                'after_payload'  => $afterPayload !== null ? json_encode($afterPayload, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'     => (string) $this->request->getIPAddress(),
                'user_agent'     => substr((string) $this->request->getUserAgent()->getAgentString(), 0, 255),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Hindari kegagalan transaksi bila tabel log belum siap pada pengujian terisolasi
        }
    }
}
