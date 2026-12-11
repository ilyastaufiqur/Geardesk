<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class OrganizationController extends BaseController
{
    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $departments = $db->table('departments')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $buildings = $db->table('buildings')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $floors = $db->table('floors AS f')
            ->select('f.*, b.name AS building_name, b.code AS building_code')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('f.deleted_at', null)
            ->orderBy('b.name', 'ASC')
            ->orderBy('f.level_order', 'ASC')
            ->get()
            ->getResultArray();

        $rooms = $db->table('rooms AS r')
            ->select('r.*, f.name AS floor_name, f.level_order, b.id AS building_id, b.name AS building_name')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('r.deleted_at', null)
            ->orderBy('b.name', 'ASC')
            ->orderBy('f.level_order', 'ASC')
            ->orderBy('r.name', 'ASC')
            ->get()
            ->getResultArray();

        $assetCategories = $db->table('asset_categories')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $ticketCategories = $db->table('ticket_categories')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('admin/organization/index', [
            'title'                        => 'Organisasi & Lokasi — GearDesk IT Helpdesk',
            'page_heading'                 => 'Organisasi, Lokasi & Kategori',
            'departments'                  => $departments,
            'buildings'                    => $buildings,
            'floors'                       => $floors,
            'rooms'                        => $rooms,
            'assetCategories'              => $assetCategories,
            'ticketCategories'             => $ticketCategories,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    // --- DEPARTMENTS ---

    public function storeDepartment(): RedirectResponse
    {
        if (!$this->validate([
            'code' => 'required|min_length[2]|max_length[30]',
            'name' => 'required|min_length[2]|max_length[120]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db   = Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($db->table('departments')->where('code', $code)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode departemen sudah digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('departments')->insert([
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();
        $this->recordAuditLog('department.created', 'departments', (string) $id, null, ['code' => $code, 'name' => $name]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Departemen berhasil ditambahkan.');
    }

    public function updateDepartment(int $id): RedirectResponse
    {
        $db   = Database::connect();
        $dept = $db->table('departments')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($dept === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Departemen tidak ditemukan.');
        }

        if (!$this->validate([
            'code' => 'required|min_length[2]|max_length[30]',
            'name' => 'required|min_length[2]|max_length[120]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($db->table('departments')->where('code', $code)->where('id !=', $id)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode departemen sudah digunakan entitas lain.');
        }

        $now      = date('Y-m-d H:i:s');
        $isActive = $this->request->getPost('is_active') === '0' ? 0 : 1;

        $db->transStart();
        $db->table('departments')->where('id', $id)->update([
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $isActive,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            'department.updated',
            'departments',
            (string) $id,
            ['code' => $dept['code'], 'name' => $dept['name'], 'is_active' => (int) $dept['is_active']],
            ['code' => $code, 'name' => $name, 'is_active' => $isActive]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Departemen berhasil diperbarui.');
    }

    public function archiveDepartment(int $id): RedirectResponse
    {
        $db   = Database::connect();
        $dept = $db->table('departments')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($dept === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Departemen tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('departments')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog('department.archived', 'departments', (string) $id, ['deleted_at' => null], ['deleted_at' => $now]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Departemen berhasil diarsipkan.');
    }

    // --- BUILDINGS ---

    public function storeBuilding(): RedirectResponse
    {
        if (!$this->validate([
            'code'    => 'required|min_length[2]|max_length[30]',
            'name'    => 'required|min_length[2]|max_length[120]',
            'address' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db   = Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        $addr = trim((string) $this->request->getPost('address'));

        if ($db->table('buildings')->where('code', $code)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode gedung sudah digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('buildings')->insert([
            'code'       => $code,
            'name'       => $name,
            'address'    => $addr !== '' ? $addr : null,
            'is_active'  => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();
        $this->recordAuditLog('building.created', 'buildings', (string) $id, null, ['code' => $code, 'name' => $name]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Gedung berhasil ditambahkan.');
    }

    public function updateBuilding(int $id): RedirectResponse
    {
        $db       = Database::connect();
        $building = $db->table('buildings')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($building === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Gedung tidak ditemukan.');
        }

        if (!$this->validate([
            'code'    => 'required|min_length[2]|max_length[30]',
            'name'    => 'required|min_length[2]|max_length[120]',
            'address' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        $addr = trim((string) $this->request->getPost('address'));
        if ($db->table('buildings')->where('code', $code)->where('id !=', $id)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode gedung sudah digunakan gedung lain.');
        }

        $now      = date('Y-m-d H:i:s');
        $isActive = $this->request->getPost('is_active') === '0' ? 0 : 1;

        $db->transStart();
        $db->table('buildings')->where('id', $id)->update([
            'code'       => $code,
            'name'       => $name,
            'address'    => $addr !== '' ? $addr : null,
            'is_active'  => $isActive,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            'building.updated',
            'buildings',
            (string) $id,
            ['code' => $building['code'], 'name' => $building['name'], 'is_active' => (int) $building['is_active']],
            ['code' => $code, 'name' => $name, 'is_active' => $isActive]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Gedung berhasil diperbarui.');
    }

    public function archiveBuilding(int $id): RedirectResponse
    {
        $db       = Database::connect();
        $building = $db->table('buildings')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($building === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Gedung tidak ditemukan.');
        }

        $activeFloors = (int) $db->table('floors')->where('building_id', $id)->where('deleted_at', null)->countAllResults();
        if ($activeFloors > 0) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Gedung masih memiliki lantai aktif. Arsipkan lantai terlebih dahulu.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('buildings')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog('building.archived', 'buildings', (string) $id, ['deleted_at' => null], ['deleted_at' => $now]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Gedung berhasil diarsipkan.');
    }

    // --- FLOORS ---

    public function storeFloor(): RedirectResponse
    {
        if (!$this->validate([
            'building_id' => 'required|integer|is_not_unique[buildings.id]',
            'name'        => 'required|min_length[1]|max_length[100]',
            'level_order' => 'required|integer',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db         = Database::connect();
        $buildingId = (int) $this->request->getPost('building_id');
        $building   = $db->table('buildings')->where('id', $buildingId)->where('deleted_at', null)->get()->getRowArray();
        if ($building === null) {
            return redirect()->back()->withInput()->with('error', 'Gedung tidak ditemukan atau sudah diarsipkan.');
        }

        $now   = date('Y-m-d H:i:s');
        $name  = trim((string) $this->request->getPost('name'));
        $level = (int) $this->request->getPost('level_order');

        $db->transStart();
        $db->table('floors')->insert([
            'building_id' => $buildingId,
            'name'        => $name,
            'level_order' => $level,
            'is_active'   => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $id = (int) $db->insertID();
        $this->recordAuditLog('floor.created', 'floors', (string) $id, null, ['building_id' => $buildingId, 'name' => $name, 'level_order' => $level]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Lantai berhasil ditambahkan.');
    }

    public function updateFloor(int $id): RedirectResponse
    {
        $db    = Database::connect();
        $floor = $db->table('floors')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($floor === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Lantai tidak ditemukan.');
        }

        if (!$this->validate([
            'building_id' => 'required|integer|is_not_unique[buildings.id]',
            'name'        => 'required|min_length[1]|max_length[100]',
            'level_order' => 'required|integer',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $now        = date('Y-m-d H:i:s');
        $buildingId = (int) $this->request->getPost('building_id');
        $name       = trim((string) $this->request->getPost('name'));
        $level      = (int) $this->request->getPost('level_order');
        $isActive   = $this->request->getPost('is_active') === '0' ? 0 : 1;

        $db->transStart();
        $db->table('floors')->where('id', $id)->update([
            'building_id' => $buildingId,
            'name'        => $name,
            'level_order' => $level,
            'is_active'   => $isActive,
            'updated_at'  => $now,
        ]);
        $this->recordAuditLog(
            'floor.updated',
            'floors',
            (string) $id,
            ['building_id' => (int) $floor['building_id'], 'name' => $floor['name'], 'level_order' => (int) $floor['level_order']],
            ['building_id' => $buildingId, 'name' => $name, 'level_order' => $level]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Lantai berhasil diperbarui.');
    }

    public function archiveFloor(int $id): RedirectResponse
    {
        $db    = Database::connect();
        $floor = $db->table('floors')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($floor === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Lantai tidak ditemukan.');
        }

        $activeRooms = (int) $db->table('rooms')->where('floor_id', $id)->where('deleted_at', null)->countAllResults();
        if ($activeRooms > 0) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Lantai masih memiliki ruangan aktif. Arsipkan ruangan terlebih dahulu.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('floors')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog('floor.archived', 'floors', (string) $id, ['deleted_at' => null], ['deleted_at' => $now]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Lantai berhasil diarsipkan.');
    }

    // --- ROOMS ---

    public function storeRoom(): RedirectResponse
    {
        if (!$this->validate([
            'floor_id' => 'required|integer|is_not_unique[floors.id]',
            'code'     => 'required|min_length[1]|max_length[40]',
            'name'     => 'required|min_length[2]|max_length[120]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db      = Database::connect();
        $floorId = (int) $this->request->getPost('floor_id');
        $floor   = $db->table('floors')->where('id', $floorId)->where('deleted_at', null)->get()->getRowArray();
        if ($floor === null) {
            return redirect()->back()->withInput()->with('error', 'Lantai tidak ditemukan atau sudah diarsipkan.');
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($db->table('rooms')->where('floor_id', $floorId)->where('code', $code)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode ruangan sudah digunakan pada lantai tersebut.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('rooms')->insert([
            'floor_id'   => $floorId,
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();
        $this->recordAuditLog('room.created', 'rooms', (string) $id, null, ['floor_id' => $floorId, 'code' => $code, 'name' => $name]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function updateRoom(int $id): RedirectResponse
    {
        $db   = Database::connect();
        $room = $db->table('rooms')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($room === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Ruangan tidak ditemukan.');
        }

        if (!$this->validate([
            'floor_id' => 'required|integer|is_not_unique[floors.id]',
            'code'     => 'required|min_length[1]|max_length[40]',
            'name'     => 'required|min_length[2]|max_length[120]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $floorId = (int) $this->request->getPost('floor_id');
        $code    = strtoupper(trim((string) $this->request->getPost('code')));
        $name    = trim((string) $this->request->getPost('name'));

        if ($db->table('rooms')->where('floor_id', $floorId)->where('code', $code)->where('id !=', $id)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode ruangan sudah digunakan pada lantai tersebut.');
        }

        $now      = date('Y-m-d H:i:s');
        $isActive = $this->request->getPost('is_active') === '0' ? 0 : 1;

        $db->transStart();
        $db->table('rooms')->where('id', $id)->update([
            'floor_id'   => $floorId,
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $isActive,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            'room.updated',
            'rooms',
            (string) $id,
            ['floor_id' => (int) $room['floor_id'], 'code' => $room['code'], 'name' => $room['name']],
            ['floor_id' => $floorId, 'code' => $code, 'name' => $name]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function archiveRoom(int $id): RedirectResponse
    {
        $db   = Database::connect();
        $room = $db->table('rooms')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($room === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Ruangan tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('rooms')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog('room.archived', 'rooms', (string) $id, ['deleted_at' => null], ['deleted_at' => $now]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Ruangan berhasil diarsipkan.');
    }

    // --- ASSET CATEGORIES ---

    public function storeAssetCategory(): RedirectResponse
    {
        if (!$this->validate([
            'code' => 'required|min_length[2]|max_length[30]',
            'name' => 'required|min_length[2]|max_length[120]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db   = Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($db->table('asset_categories')->where('code', $code)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode kategori aset sudah digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('asset_categories')->insert([
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();
        $this->recordAuditLog('asset_category.created', 'asset_categories', (string) $id, null, ['code' => $code, 'name' => $name]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Kategori aset berhasil ditambahkan.');
    }

    public function updateAssetCategory(int $id): RedirectResponse
    {
        $db  = Database::connect();
        $cat = $db->table('asset_categories')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($cat === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Kategori aset tidak ditemukan.');
        }

        if (!$this->validate([
            'code' => 'required|min_length[2]|max_length[30]',
            'name' => 'required|min_length[2]|max_length[120]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($db->table('asset_categories')->where('code', $code)->where('id !=', $id)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode kategori aset sudah digunakan kategori lain.');
        }

        $now      = date('Y-m-d H:i:s');
        $isActive = $this->request->getPost('is_active') === '0' ? 0 : 1;

        $db->transStart();
        $db->table('asset_categories')->where('id', $id)->update([
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $isActive,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            'asset_category.updated',
            'asset_categories',
            (string) $id,
            ['code' => $cat['code'], 'name' => $cat['name'], 'is_active' => (int) $cat['is_active']],
            ['code' => $code, 'name' => $name, 'is_active' => $isActive]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Kategori aset berhasil diperbarui.');
    }

    public function archiveAssetCategory(int $id): RedirectResponse
    {
        $db  = Database::connect();
        $cat = $db->table('asset_categories')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($cat === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Kategori aset tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('asset_categories')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog('asset_category.archived', 'asset_categories', (string) $id, ['deleted_at' => null], ['deleted_at' => $now]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Kategori aset berhasil diarsipkan.');
    }

    // --- TICKET CATEGORIES ---

    public function storeTicketCategory(): RedirectResponse
    {
        if (!$this->validate([
            'code'        => 'required|min_length[2]|max_length[30]',
            'name'        => 'required|min_length[2]|max_length[120]',
            'description' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db   = Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        $desc = trim((string) ($this->request->getPost('description') ?? ''));

        if ($db->table('ticket_categories')->where('code', $code)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode kategori tiket sudah digunakan.');
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $this->request->getPost('is_active') === '0' ? 0 : 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($db->fieldExists('description', 'ticket_categories')) {
            $data['description'] = $desc !== '' ? $desc : null;
        }

        $db->transStart();
        $db->table('ticket_categories')->insert($data);
        $id = (int) $db->insertID();
        $this->recordAuditLog('ticket_category.created', 'ticket_categories', (string) $id, null, ['code' => $code, 'name' => $name]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Kategori tiket berhasil ditambahkan.');
    }

    public function updateTicketCategory(int $id): RedirectResponse
    {
        $db  = Database::connect();
        $cat = $db->table('ticket_categories')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($cat === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Kategori tiket tidak ditemukan.');
        }

        if (!$this->validate([
            'code'        => 'required|min_length[2]|max_length[30]',
            'name'        => 'required|min_length[2]|max_length[120]',
            'description' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $code     = strtoupper(trim((string) $this->request->getPost('code')));
        $name     = trim((string) $this->request->getPost('name'));
        $desc     = trim((string) ($this->request->getPost('description') ?? ''));
        $isActive = $this->request->getPost('is_active') === '0' ? 0 : 1;

        if ($db->table('ticket_categories')->where('code', $code)->where('id !=', $id)->get()->getRowArray() !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode kategori tiket sudah digunakan kategori lain.');
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'       => $code,
            'name'       => $name,
            'is_active'  => $isActive,
            'updated_at' => $now,
        ];
        if ($db->fieldExists('description', 'ticket_categories')) {
            $data['description'] = $desc !== '' ? $desc : null;
        }

        $db->transStart();
        $db->table('ticket_categories')->where('id', $id)->update($data);
        $this->recordAuditLog(
            'ticket_category.updated',
            'ticket_categories',
            (string) $id,
            ['code' => $cat['code'], 'name' => $cat['name'], 'is_active' => (int) $cat['is_active']],
            ['code' => $code, 'name' => $name, 'is_active' => $isActive]
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Kategori tiket berhasil diperbarui.');
    }

    public function archiveTicketCategory(int $id): RedirectResponse
    {
        $db  = Database::connect();
        $cat = $db->table('ticket_categories')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($cat === null) {
            return redirect()->to(site_url('admin/organization'))->with('error', 'Kategori tiket tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('ticket_categories')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog('ticket_category.archived', 'ticket_categories', (string) $id, ['deleted_at' => null], ['deleted_at' => $now]);
        $db->transComplete();

        return redirect()->to(site_url('admin/organization'))->with('success', 'Kategori tiket berhasil diarsipkan.');
    }

    private function recordAuditLog(
        string $action,
        string $entityType,
        ?string $entityId,
        ?array $beforePayload = null,
        ?array $afterPayload = null
    ): void {
        try {
            Database::connect()->table('activity_logs')->insert([
                'actor_user_id'  => session()->get('user_id') !== null ? (int) session()->get('user_id') : null,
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
