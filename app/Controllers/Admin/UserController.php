<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class UserController extends BaseController
{
    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $users = $db->table('users')
            ->select('users.*, roles.slug AS role_slug, roles.name AS role_name, departments.name AS department_name, buildings.name AS building_name')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->join('departments', 'departments.id = users.department_id', 'left')
            ->join('buildings', 'buildings.id = users.homebase_building_id', 'left')
            ->where('users.deleted_at', null)
            ->orderBy('users.id', 'DESC')
            ->get()
            ->getResultArray();

        $roles       = $db->table('roles')->orderBy('id', 'ASC')->get()->getResultArray();
        $departments = $db->table('departments')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();
        $buildings   = $db->table('buildings')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('admin/users/index', [
            'title'                        => 'Manajemen User — GearDesk IT Helpdesk',
            'page_heading'                 => 'Manajemen User & Peran',
            'users'                        => $users,
            'roles'                        => $roles,
            'departments'                  => $departments,
            'buildings'                    => $buildings,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'name'                 => 'required|min_length[2]|max_length[150]',
            'email'                => 'required|valid_email|max_length[160]',
            'employee_no'          => 'permit_empty|max_length[40]',
            'password'             => 'required|min_length[8]|max_length[255]',
            'role_id'              => 'required|integer|is_not_unique[roles.id]',
            'department_id'        => 'permit_empty|integer',
            'homebase_building_id' => 'permit_empty|integer',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db    = Database::connect();
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $empNo = trim((string) $this->request->getPost('employee_no'));
        $empNo = $empNo !== '' ? $empNo : null;

        $existingEmail = $db->table('users')->where('email', $email)->get()->getRowArray();
        if ($existingEmail !== null) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email sudah terdaftar pada sistem.');
        }

        if ($empNo !== null) {
            $existingEmp = $db->table('users')->where('employee_no', $empNo)->get()->getRowArray();
            if ($existingEmp !== null) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Nomor induk karyawan sudah digunakan.');
            }
        }

        $deptId     = $this->request->getPost('department_id') !== '' && $this->request->getPost('department_id') !== null
            ? (int) $this->request->getPost('department_id')
            : null;
        $buildingId = $this->request->getPost('homebase_building_id') !== '' && $this->request->getPost('homebase_building_id') !== null
            ? (int) $this->request->getPost('homebase_building_id')
            : null;
        $isActive   = $this->request->getPost('is_active') === '0' ? 0 : 1;
        $now        = date('Y-m-d H:i:s');

        $payload = [
            'employee_no'          => $empNo,
            'name'                 => trim((string) $this->request->getPost('name')),
            'email'                => $email,
            'password_hash'        => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role_id'              => (int) $this->request->getPost('role_id'),
            'department_id'        => $deptId,
            'homebase_building_id' => $buildingId,
            'is_active'            => $isActive,
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        $db->transStart();
        $db->table('users')->insert($payload);
        $newId = (int) $db->insertID();
        $this->recordAuditLog(
            actorUserId: (int) session()->get('user_id'),
            action: 'user.created',
            entityType: 'users',
            entityId: (string) $newId,
            afterPayload: [
                'id'                   => $newId,
                'employee_no'          => $empNo,
                'name'                 => $payload['name'],
                'email'                => $email,
                'role_id'              => $payload['role_id'],
                'department_id'        => $deptId,
                'homebase_building_id' => $buildingId,
                'is_active'            => $isActive,
            ],
            reason: 'Pembuatan akun pengguna oleh Admin'
        );
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan data pengguna baru.');
        }

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function update(int $id): RedirectResponse
    {
        $db   = Database::connect();
        $user = $db->table('users')
            ->where('id', $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($user === null) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Data pengguna tidak ditemukan.');
        }

        $rules = [
            'name'                 => 'required|min_length[2]|max_length[150]',
            'email'                => 'required|valid_email|max_length[160]',
            'employee_no'          => 'permit_empty|max_length[40]',
            'password'             => 'permit_empty|min_length[8]|max_length[255]',
            'role_id'              => 'required|integer|is_not_unique[roles.id]',
            'department_id'        => 'permit_empty|integer',
            'homebase_building_id' => 'permit_empty|integer',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $empNo = trim((string) $this->request->getPost('employee_no'));
        $empNo = $empNo !== '' ? $empNo : null;

        $dupEmail = $db->table('users')
            ->where('email', $email)
            ->where('id !=', $id)
            ->get()
            ->getRowArray();
        if ($dupEmail !== null) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email sudah digunakan pengguna lain.');
        }

        if ($empNo !== null) {
            $dupEmp = $db->table('users')
                ->where('employee_no', $empNo)
                ->where('id !=', $id)
                ->get()
                ->getRowArray();
            if ($dupEmp !== null) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Nomor induk karyawan sudah digunakan pengguna lain.');
            }
        }

        $deptId     = $this->request->getPost('department_id') !== '' && $this->request->getPost('department_id') !== null
            ? (int) $this->request->getPost('department_id')
            : null;
        $buildingId = $this->request->getPost('homebase_building_id') !== '' && $this->request->getPost('homebase_building_id') !== null
            ? (int) $this->request->getPost('homebase_building_id')
            : null;
        $isActive   = $this->request->getPost('is_active') === '0' ? 0 : 1;
        $now        = date('Y-m-d H:i:s');

        $updateData = [
            'employee_no'          => $empNo,
            'name'                 => trim((string) $this->request->getPost('name')),
            'email'                => $email,
            'role_id'              => (int) $this->request->getPost('role_id'),
            'department_id'        => $deptId,
            'homebase_building_id' => $buildingId,
            'is_active'            => $isActive,
            'updated_at'           => $now,
        ];

        $newPassword = (string) $this->request->getPost('password');
        if ($newPassword !== '') {
            $updateData['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $before = [
            'employee_no'          => $user['employee_no'],
            'name'                 => $user['name'],
            'email'                => $user['email'],
            'role_id'              => (int) $user['role_id'],
            'department_id'        => $user['department_id'] !== null ? (int) $user['department_id'] : null,
            'homebase_building_id' => $user['homebase_building_id'] !== null ? (int) $user['homebase_building_id'] : null,
            'is_active'            => (int) $user['is_active'],
        ];

        $after = [
            'employee_no'          => $updateData['employee_no'],
            'name'                 => $updateData['name'],
            'email'                => $updateData['email'],
            'role_id'              => $updateData['role_id'],
            'department_id'        => $updateData['department_id'],
            'homebase_building_id' => $updateData['homebase_building_id'],
            'is_active'            => $updateData['is_active'],
            'password_changed'     => $newPassword !== '',
        ];

        $db->transStart();
        $db->table('users')->where('id', $id)->update($updateData);
        $this->recordAuditLog(
            actorUserId: (int) session()->get('user_id'),
            action: 'user.updated',
            entityType: 'users',
            entityId: (string) $id,
            beforePayload: $before,
            afterPayload: $after,
            reason: 'Pembaruan profil/peran pengguna oleh Admin'
        );
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui data pengguna.');
        }

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $db        = Database::connect();
        $actorId   = (int) (session()->get('user_id') ?? 0);
        $user      = $db->table('users')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();

        if ($user === null) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Pengguna tidak ditemukan.');
        }

        if ($id === $actorId && (int) $user['is_active'] === 1) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Anda tidak dapat menonaktifkan akun sendiri yang sedang aktif.');
        }

        $newStatus = (int) $user['is_active'] === 1 ? 0 : 1;
        $now       = date('Y-m-d H:i:s');

        $db->transStart();
        $db->table('users')->where('id', $id)->update([
            'is_active'  => $newStatus,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            actorUserId: $actorId,
            action: 'user.status_toggled',
            entityType: 'users',
            entityId: (string) $id,
            beforePayload: ['is_active' => (int) $user['is_active']],
            afterPayload: ['is_active' => $newStatus],
            reason: $newStatus === 1 ? 'Aktivasi akun pengguna' : 'Penonaktifan akun pengguna'
        );
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Gagal mengubah status aktif akun.');
        }

        return redirect()->to(site_url('admin/users'))
            ->with('success', $newStatus === 1 ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.');
    }

    public function archive(int $id): RedirectResponse
    {
        $db      = Database::connect();
        $actorId = (int) (session()->get('user_id') ?? 0);
        $user    = $db->table('users')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();

        if ($user === null) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Pengguna tidak ditemukan.');
        }

        if ($id === $actorId) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Anda tidak dapat mengarsipkan akun sendiri yang sedang login.');
        }

        $now = date('Y-m-d H:i:s');

        $db->transStart();
        $db->table('users')->where('id', $id)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->recordAuditLog(
            actorUserId: $actorId,
            action: 'user.archived',
            entityType: 'users',
            entityId: (string) $id,
            beforePayload: ['is_active' => (int) $user['is_active'], 'deleted_at' => null],
            afterPayload: ['is_active' => 0, 'deleted_at' => $now],
            reason: 'Pengarsipan akun pengguna oleh Admin'
        );
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->to(site_url('admin/users'))
                ->with('error', 'Gagal mengarsipkan akun pengguna.');
        }

        return redirect()->to(site_url('admin/users'))
            ->with('success', 'Akun pengguna berhasil diarsipkan.');
    }

    private function recordAuditLog(
        ?int $actorUserId,
        string $action,
        string $entityType,
        ?string $entityId,
        ?array $beforePayload = null,
        ?array $afterPayload = null,
        ?string $reason = null
    ): void {
        try {
            Database::connect()->table('activity_logs')->insert([
                'actor_user_id'  => $actorUserId,
                'action'         => $action,
                'entity_type'    => $entityType,
                'entity_id'      => $entityId,
                'before_payload' => $beforePayload !== null ? json_encode($beforePayload, JSON_UNESCAPED_UNICODE) : null,
                'after_payload'  => $afterPayload !== null ? json_encode($afterPayload, JSON_UNESCAPED_UNICODE) : null,
                'reason'         => $reason,
                'ip_address'     => (string) $this->request->getIPAddress(),
                'user_agent'     => substr((string) $this->request->getUserAgent()->getAgentString(), 0, 255),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Hindari kegagalan transaksi bila tabel log belum siap pada pengujian terisolasi
        }
    }
}
